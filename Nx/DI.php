<?php
    namespace Nx {

        class DI {

            protected static $vars = [];
            protected static $getters = [];



            public static function set($key, $val) {
                if(is_callable($val)) {
                    self::$getters[$key] = $val;
                }
                else {
                    self::$vars[$key] = $val;
                }
            }



            public static function get($key) {
                if(! isset(self::$vars[$key])) {
                    if(isset(self::$getters[$key])) {
                        $func = self::$getters[$key];
                        self::$vars[$key] = $func();
                    }
                    else {
                        return null;
                    }
                }

                return self::$vars[$key];
            }


        }
    }
?>