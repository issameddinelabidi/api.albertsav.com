<?php
    /*
        The file have to exists on the S3 bucket
        Think about the action you want to make : scale or crop
        Set the filename that you want to crop/scale : f_5dba273ca1ebc.jpg
        For crop : set the square size you want 150x150
        For scale : set the number of pixels you want to have : 76800 (usefull for retina display) 
        Add these datas like the example bellow : ?key=ACTION/SIZE/FILENAME
    */
    include(__DIR__ . "/inc.php");
    require __DIR__ .'/vendor/autoload.php';

    $region = AWS_REGION;

    $sdk = new \Aws\Sdk([
        'version'     => 'latest',
        'region'      => $region,
        'credentials' => unserialize(AWS_CREDENTIALS)
    ]);

    $bucket = S3_BUCKET;
    $s3 = $sdk->createS3();

    $start_crop_x = 0;
    $start_crop_y = 0;

    if(!empty($_GET['key'])) {
        $args = explode("/", $_GET['key']);
        $file = array_pop($args);

        $url = "https://$bucket.s3-$region.amazonaws.com/$file";
        $blob = @file_get_contents($url);

        $img = imagecreatefromstring($blob);
        list($w, $h) = getimagesizefromstring($blob);

        switch($args[0]) {
            case "scale":
                $px = $args[1];

                if ($px > ($w*$h)) {
                    $tmp_img = $img;
                } else {
                    $new_full_width  = sqrt($px * $w / $h);
                    $new_width = ceil($new_full_width);
                    $new_height = ceil($px / $new_full_width);

                    $tmp_img = imagecreatetruecolor($new_width,$new_height);
                    imagecopyresampled($tmp_img, $img, 0, 0, 0, 0, $new_width, $new_height, $w, $h);
                }
                break;

            case "crop":
                list($width, $height) = explode('x', $args[1]);

                if ($w > $h) {
                    $new_height =   $height;
                    $new_width  =   floor($w * ($new_height / $h));
                    $crop_x     =   ceil(($w - $h) / 2);
                    $crop_y     =   0;
                } else {
                    $new_width  =   $width;
                    $new_height =   floor($h * ($new_width / $w ));
                    $crop_x     =   0;
                    $crop_y     =   ceil(($h - $w) / 2);
                }

                $tmp_img = imagecreatetruecolor($width, $height);

                // $start_crop_x = 10;
                // $start_crop_y = 10;
                
                imagecopyresampled($tmp_img, $img, $start_crop_x, $start_crop_y, $crop_x, $crop_y, $new_width, $new_height, $w, $h);
                break;

            default:
                header("HTTP/1.0 404 Not Found");
                die();
        }

        header('Content-Type: image/jpeg');
        ob_start();
        imagejpeg($tmp_img);
        $st = ob_get_flush();
        flush();

        imagedestroy($tmp_img);
        imagedestroy($img);

        $result = $s3->putObject([
            'Bucket' => $bucket,
            'Key'    => $_GET['key'],
            'Content-Type' => 'image/jpeg',
            'Content-Disposition' => "inline",
            "ACL" => "public-read",
            'Body'   => $st
        ]);
    }
    else {
        header("HTTP/1.0 404 Not Found");
        die();
    }
?>