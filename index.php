<?php
define('ROOT_PATH', __DIR__);

include('include.php');

$languages = ['fr', 'en', 'es'];

date_default_timezone_set('Europe/Paris');

$__LANG__ = \Nx\Utils::prefered_language($languages);

$api = new Nx\RestAPI\API([
    "database" => DB_NAME,
    "columnForDelete" => "deleted",
    "genericFilter" => function () {
        if (empty($_SERVER['HTTP_SEND_ALL']) && strpos(urldecode($_SERVER['QUERY_STRING']), "filter[]=change_dt") === false) {
            return array('deleted,eq,0');
        }
    },
    "aclFilter" => function () use ($__LANG__) {
        return ["__lang" => $__LANG__];
    },
    "checkRightsLevel" => function () {
        $user = \Nx\DI::get('user');

        return $user ? $user->access_level : 0;
    },
    "upload" => [
        'class' => "File",
        'handler' => new \Nx\RestAPI\S3FileUploader(S3_BUCKET, AWS_REGION)
    ],
    "auth" => [
        "class" => "User",
        "getId" => function () {
            $user = \Nx\DI::get('user');
            return $user ? $user->id : -1;
        },
        "check" => function () {
            if (!empty($_SERVER['PHP_AUTH_USER']) && !empty($_SERVER['PHP_AUTH_PW'])) {
                $db = \Nx\DI::get('db');

                $user = User::checkLogin($_SERVER['PHP_AUTH_USER'], $_SERVER['PHP_AUTH_PW']);
            } else {
                $user = null;
            }

            \Nx\DI::set('user', $user);
        }
    ]
]);

$api->handle();
