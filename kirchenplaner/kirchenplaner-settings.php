<?php
function kirchenplaner_settings() {
    $apikey = get_option('kirchenplaner_apikey','') ? get_option('kirchenplaner_apikey','') : '';
    $apiurl = get_option('kirchenplaner_apiurl','') ? get_option('kirchenplaner_apiurl','') : 'https://www.portal.kirchenplaner.de';
    $csslib = get_option('kirchenplaner_csslib','') ? get_option('kirchenplaner_csslib','') : '';
    ?>
    <div class="wrap">
        <form method="post" action="<?php echo esc_url( admin_url('admin.php') );?>">
            <?php wp_nonce_field( 'kirchenplaner_save_options' ); ?>
            <table class="widefat">
                <tr>
                    <td>API Key</td>
                    <td><input type="text" name="apikey" class="regular-text" value="<?php echo esc_attr( $apikey ); ?>"></td>
                </tr>
                <tr>
                    <td>API URL</td>
                    <td><input type="text" name="apiurl" class="regular-text" value="<?php echo esc_attr( $apiurl ); ?>"></td>
                </tr>
                <tr>
                    <td>CSS Bibliothek laden?</td>
                    <td>
                        <select name="csslib">
                            <option value="" <?php echo $csslib == '' ? 'selected="selected"' : '';?>>Keine</option>
                            <option value="bootstrap3" <?php echo $csslib == 'bootstrap3' ? 'selected="selected"' : '';?>>Bootstrap 3</option>
                            <option value="bootstrap4" <?php echo $csslib == 'bootstrap4' ? 'selected="selected"' : '';?>>Bootstrap 4</option>
                        </select>
                    </td>
                </tr>
            </table>
            <input type="hidden" name="action" value="update_kirchenplaner_options" />
            <p><button type="submit" class="button button-primary button-large"><?php _e('Speichern','kirchenplaner'); ?></button></p>
        </form>
    </div>
<?php } ?>