"""Integration checks against a disposable, local WordPress installation.
Requires beautifulsoup4 and tests/wp-fixtures.php installed as an MU plugin.
Environment: KP_BASE, KP_USER, KP_PASSWORD. Creates test content and changes options.
"""
import http.cookiejar, json, os, re, urllib.parse, urllib.request
from bs4 import BeautifulSoup

BASE = os.environ.get('KP_BASE', 'http://127.0.0.1:18083')
assert urllib.parse.urlparse(BASE).hostname in ('127.0.0.1', 'localhost'), 'Use a local test site'
client = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
checks = []

def request(path, data=None, expected=200):
    payload = urllib.parse.urlencode(data, doseq=True).encode() if data is not None else None
    try:
        response = client.open(urllib.parse.urljoin(BASE, path), payload, timeout=60)
    except urllib.error.HTTPError as error:
        response = error
    body = response.read().decode('utf-8')
    assert response.code == expected, (path, response.code, body[-1200:])
    assert not re.search(r'<b>(Warning|Deprecated|Notice|Fatal error)</b>', body), (path, re.findall(r'<b>(?:Warning|Deprecated|Notice|Fatal error)</b>.{0,500}', body)[:8])
    assert 'Invalid post type.' not in body and 'critical error on this website' not in body, path
    return body

def form_values(html, selector):
    form = BeautifulSoup(html, 'html.parser').select_one(selector)
    assert form is not None, selector
    data = {}
    for field in form.select('input[name],textarea[name],select[name]'):
        name = field['name']; kind = field.get('type', '')
        if kind in ('submit', 'button', 'reset', 'file') or field.has_attr('disabled'): continue
        if kind in ('checkbox', 'radio') and not field.has_attr('checked'): continue
        if field.name == 'select':
            selected = field.select('option[selected]')
            if not selected and not field.has_attr('multiple'): selected = field.select('option')[:1]
            value = [o.get('value', o.get_text()) for o in selected]
            if field.has_attr('multiple'):
                data[name] = value; continue
            value = value[0] if value else ''
        else: value = field.get_text() if field.name == 'textarea' else field.get('value', '')
        data[name] = value
    return data

request('/wp-login.php')
request('/wp-login.php', {'log':os.environ.get('KP_USER','kp_test'),'pwd':os.environ.get('KP_PASSWORD','LocalTest-Only-2026'),'redirect_to':BASE+'/wp-admin/','testcookie':'1'})
assert 'wp-admin-bar-my-account' in request('/wp-admin/'), 'Login failed'
settings_path = '/wp-admin/edit.php?post_type=ax_kirchenplaner&page=kirchenplaner_settings'
settings = form_values(request(settings_path), '.wrap form')
settings.update(apikey='local-fixture-key', apiurl=BASE, csslib='bootstrap3')
request('/wp-admin/admin.php', settings)
assert 'local-fixture-key' in request(settings_path)
checks.append('settings save')
request('/wp-admin/admin.php', {'action':'update_kirchenplaner_options','apikey':'unauthorized'}, expected=403)
assert 'local-fixture-key' in request(settings_path)
checks.append('invalid nonce rejected')
request('/wp-admin/edit.php?post_type=ax_kirchenplaner')
body = request('/wp-admin/post-new.php?post_type=ax_kirchenplaner')
data = form_values(body, '#post')
post_id = data['post_ID']
# Preserve the exact historical APF form names and serialization structure.
id_key = next(k for k in data if k.endswith('[kirchenplanerId]') or k == 'kirchenplanerId')
planner_id = data[id_key]
data.update(post_title='PHP compatibility test', publish='Publish', post_status='publish')
query_key = next(k for k in data if '[query_abruftage]' in k)
data[query_key] = '42'
# Populate selects using API fixtures, including the previously undefined category list.
for key in list(data):
    if '[query_gemeinden]' in key: data[key] = ['101']
    if '[search_rubriken]' in key: data[key] = ['301|Gottesdienst']
request('/wp-admin/post.php', data)
edit = request('/wp-admin/post.php?post='+post_id+'&action=edit')
saved = form_values(edit, '#post')
assert saved[query_key] == '42', ('metadata save failed', saved.get(query_key))
assert saved[id_key] == planner_id, 'Planner ID changed'
assert 'Gottesdienst' in edit and 'Testgemeinde' in edit and 'Testkirche' in edit
listing = request('/wp-admin/edit.php?post_type=ax_kirchenplaner')
assert '[kirchenplaner id=' in listing
checks.append('planner create, save, reload, API choices, shortcode column')
# A subscriber must be rejected before the options handler changes anything.
client = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
request('/wp-login.php')
request('/wp-login.php', {'log':'kp_subscriber','pwd':'LocalSubscriber-2026','redirect_to':BASE+'/wp-admin/','testcookie':'1'})
request('/wp-admin/admin.php', settings, expected=403)
checks.append('subscriber rejected')
print(json.dumps({'base':BASE,'post_id':post_id,'planner_id':planner_id,'checks':checks}))
