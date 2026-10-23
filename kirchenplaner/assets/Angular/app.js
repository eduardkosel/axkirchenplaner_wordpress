angular.element(document).ready(function() { 
    angular.bootstrap(document, ['kirchenPlanerApp']);
});
var app = angular.module("kirchenPlanerApp", ['ui.bootstrap', 'angular.filter', 'ngAnimate', 'duScroll']);