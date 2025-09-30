<?php
    namespace Nx {

        class RedisSession implements \SessionHandlerInterface {

            const DELAY = 15550000; // 6 monthes

            public function __construct($id = null) {
                session_set_save_handler($this, true);
                if($id !== null) {
                    session_id($id);
                }
                session_start();
            }



            public function open($savePath, $sessionName) {
                return true;
            }



            public function close() {
                return true;
            }



            public function read($id){
                $redis = \Nx\DI::get('redis');
                $key = "NX:session:$id";

                $redis->expire($key, self::DELAY);
                return $redis->get($key);
            }



            public function write($id, $data){
                $redis = \Nx\DI::get('redis');
                $redis->setex("NX:session:$id", self::DELAY, $data);
                return true;
            }



            public function destroy($id){
                $redis = \Nx\DI::get('redis');
                $redis->del("NX:session:$id");
                return true;
            }



            public function gc($maxlifetime) { }



            public function __get($key) {
                return isset($_SESSION[$key]) ? $_SESSION[$key] : null;
            }



            public function __set($key, $val) {
                $_SESSION[$key] = $val;
            }

            public function id($id = null) {
                if($id !== null) {
                    session_id($id);
                }

                return session_id();
            }

        }
    }
?>