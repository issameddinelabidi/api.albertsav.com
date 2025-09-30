<?php

    namespace Nx\RestAPI {

        class CURLOutputStream {
            protected $fp;
            protected $in_headers = true;
            protected $buffer;



            public function stream_open($path, $mode, $options, &$opened_path) {
                if($mode != "w") {
                    throw new \Exception("You can only write");
                }

                $this->fp = fopen("php://output", "w");

                $this->buffer = "";
                return true;
            }



            public function stream_close() {
                fclose($this->fp);
            }



            public function stream_read($count) {
                throw new \Exception("You can only write");
            }



            public function stream_write($data){
                if($this->in_headers) {
                    $this->buffer .= $data;

                    do {
                        $pos = strpos($this->buffer, "\n");
                        if($pos === FALSE) {
                            return strlen($data);
                        }

                        //  var_dump($this->buffer);

                        $line = trim(substr($this->buffer, 0, $pos + 1));
                        $this->buffer = substr($this->buffer, $pos + 1);

                        if(! strlen($line)) {
                            $this->in_headers = false;
                        }
                        else {
                            header($line);
                        }
                    }
                    while($this->in_headers);

                    //echo $this->buffer;
                    fwrite($this->fp, $this->buffer);
                }
                else {
                //echo $this->data;
                fwrite($this->fp, $data);
                }

                return strlen($data);
            }



            public function stream_tell(){
                return 0;
            }



            public function stream_eof(){
                return false;
            }



            //public function stream_seek($offset, $whence)  {  }



            public function stream_metadata($path, $option, $var) {
                return false;
            }
        }

        stream_wrapper_register("curl", "\Nx\RestAPI\CURLOutputStream");

    }
?>