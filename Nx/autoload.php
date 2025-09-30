<?php
    date_default_timezone_set('UTC');

    spl_autoload_register(function($class_name) {
        $file_name = __DIR__. "/../". strtr($class_name, "\\", "/") . ".php";
        if(file_exists($file_name)) {
            include($file_name);
        }
    });

    spl_autoload_register(function($class_name) {
        $file_name = __DIR__. "/../.traits/". basename(strtr($class_name, "\\", "/")) . ".php";
        if(file_exists($file_name)) {
            include($file_name);
        }
    });

    spl_autoload_register(function($class_name) {
        $file_name = __DIR__. "/../models/". basename(strtr($class_name, "\\", "/")) . ".php";
        if(file_exists($file_name)) {
            include($file_name);
        }
    });
?>