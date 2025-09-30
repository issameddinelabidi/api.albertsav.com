<?php
class UserRequest implements \JsonSerializable
{
    use \Nx\RestAPI\Traits\UserRequest {
        _nx_sqlForList as __nx_sqlForList;
        _nx_sqlForDelete as __nx_sqlForDelete;
        _nx_sqlForUpdate as __nx_sqlForUpdate;
        _nx_sqlForCreate as __nx_sqlForCreate;
        _nx_sqlForGet as __nx_sqlForGet;
    }

    /**
     * @access_level: 10
     **/
    protected static function _nx_sqlForList(array &$params = array())
    {
        return self::__nx_sqlForList($params);
    }


    /**
     * @access_level: 0
     **/
    protected static function _nx_sqlForCreate(array  &$params)
    {
        $db = \Nx\DI::get('db');

        $demUser = $db->prepare("SELECT id, email FROM user WHERE email = ?");
        $demUser->execute([$params['email']]);

        if ($demUser->rowCount() != 1) {
            throw new \Exception("User not found", 3007);
        }

        $user = $demUser->fetch(PDO::FETCH_ASSOC);

        switch ($params['type']) {
            case "recoverPassword":
                $jwt_array = [
                    'user_id' => $user['id'],
                    'user_email' => $user['email'],
                    'validity_link' => time() + (60 * 15)
                ];

                $hash = JWT::encode($jwt_array, JWT_KEY);

                $link = SITE_URL . '/connexion?recoverPassword=' . $hash;

                $wanted_email = Email::_nx_getOne(2, [], $db);

                $mailContent = $wanted_email->content;
                $to_find = [
                    '{{reset_link}}'
                ];

                $to_replace = [
                    $link
                ];
                $mailContent = str_replace($to_find, $to_replace, $mailContent);

                try {
                    APPUP::sib_mail($user['email'], $user['email'], $wanted_email->subject, $mailContent);
                } catch (Exception $e) {
                    throw new Exception($e->getMessage(), 40600);
                }
                break;
            case 'changePassword':
                $encoded_password = $_GET['pass'];

                $encoded_password = substr($encoded_password, 0, -1);
                $password = JWT::decode($encoded_password, JWT_KEY);

                if (empty($password) or strlen($password) < 6) {
                    throw new \Exception('Password too short (min. 6 chars).', 3005);
                }

                $new_pass = password_hash($password, PASSWORD_BCRYPT);

                $edit = $db->prepare("UPDATE user SET password=:password WHERE email=:email");
                $edit->execute([
                    ':password' => $new_pass,
                    ':email' => $params['email']
                ]);
                break;

            case "firstPassword":
                $jwt_array = [
                    'user_id' => $user['id'],
                    'user_email' => $user['email'],
                    'validity_link' => time() + (60 * 15)
                ];

                $hash = JWT::encode($jwt_array, JWT_KEY);

                $link = SITE_URL . '/connexion?recoverPassword=' . $hash;

                $wanted_email = Email::_nx_getOne(1, [], $db);

                $mailContent = $wanted_email->content;
                $to_find = [
                    '{{site_url}}',
                    '{{username}}',
                    '{{reset_link}}'
                ];

                $to_replace = [
                    SITE_URL,
                    $user['username'],
                    $link
                ];
                $mailContent = str_replace($to_find, $to_replace, $mailContent);

                try {
                    APPUP::sib_mail($user['email'], $user['email'], $wanted_email->subject, $mailContent);
                } catch (Exception $e) {
                    throw new Exception($e->getMessage(), 40600);
                }
                break;

            default:
                throw new \Exception("Type is not allowed", 3008);
                break;
        }

        return self::__nx_sqlForCreate($params);
    }

    /**
     * @access_level: 10
     **/
    protected static function _nx_sqlForGet(&$id, array $params = array(), array $acl_condition = array())
    {
        return self::__nx_sqlForGet($id, $params, $acl_condition);
    }

    protected static function _nx_postCreate(UserRequest $userRequest)
    {
        if ($userRequest->type == 'changePassword') {
            $db = \Nx\DI::get('db');

            $demUser = $db->prepare("SELECT id, email, username FROM user WHERE email = ?");
            $demUser->execute([$userRequest->email]);

            if ($demUser->rowCount() != 1) {
                throw new \Exception("User not found", 3007);
            }

            $user = $demUser->fetch(PDO::FETCH_ASSOC);
        }
    }

    //protected function _nx_hide(Array $vars) { return $vars; }
}
