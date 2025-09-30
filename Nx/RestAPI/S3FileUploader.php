<?php

namespace Nx\RestAPI {
class S3FileUploader extends SimpleFileUploader {

  protected $bucket;
  protected $s3Client;
  protected $region;

  public function __construct($bucket, $region = "us-est-2") {


    $sdk = new \Aws\Sdk([
      'version'     => 'latest',
      'region'      => $region,
      'credentials' => unserialize(AWS_CREDENTIALS)
    ]);

    $this->bucket = $bucket;
    $this->region = $region;

    $this->s3Client = $sdk->createS3();



  }

  public function handle($file, $type = "") {



    $mime = mime_content_type($file['tmp_name']);
    $ext = $this->mimeToExt($mime);


    $file_name = uniqid("f_") . $ext;
    // Send a PutObject request and get the result object.
    $result = $this->s3Client->putObject([
        'Bucket' => $this->bucket,
        'Key'    => $file_name,
        'ContentType' => $mime,
        "ACL" => "public-read",
        'Body'   => fopen($file['tmp_name'], "r")
    ]);


    /*if(!empty($type)) {
      $type = "/$type";
    }

    if(! file_exists($this->root ."/". $this->path . $type)) {
      mkdir($this->root ."/".$this->path ."/". $type, 0777, true);
    }
*/



    return array('mime' => $mime,
        'file_name' => $file_name,
        'url' => stripslashes("https://". $this->bucket .".s3.". $this->region .".amazonaws.com/".$file_name)
      );
  }


  }
}


?>
