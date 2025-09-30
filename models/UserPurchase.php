<?php
class UserPurchase implements \JsonSerializable
{
	use \Nx\RestAPI\Traits\UserPurchase {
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
		return self::__nx_sqlForCreate($params);
	}

	/**
	 * @access_level: 0
	 **/
	protected static function _nx_sqlForGet(&$id, array $params = array(), array $acl_condition = array())
	{
		return self::__nx_sqlForGet($id, $params, $acl_condition);
	}

	//protected function _nx_hide(Array $vars) { return $vars; }


	protected static function _nx_postCreate(UserPurchase $userPurchase)
	{
		$db = \Nx\DI::get('db');

		// $user_unique_id = $userPurchase->user_unique_id;
		$member_until = date('Y-m-d 23:59:59', $userPurchase->period_end);
		$stripe_id = $userPurchase->customer_id;
		$user_email = $userPurchase->customer_email;

		//Check if user exists or not
		$get_user = $db->query("SELECT * FROM user WHERE stripe_id='$stripe_id'")->fetch(PDO::FETCH_ASSOC);

		if (empty($get_user)) {
			$get_user = $db->query("SELECT * FROM user WHERE email='$user_email'")->fetch(PDO::FETCH_ASSOC);
		}

		if (!empty($get_user)) {
			$user_to_update = $get_user['id'];

			//If it's Extra
			if ($userPurchase->bought_plan == 99) {
				$db->query("UPDATE user SET extra_member_until='$member_until' WHERE id='$user_to_update'");


				//Send mail bienvenue
				$wanted_email = Email::_nx_getOne(8, [], $db);

				$mailContent = $wanted_email->content;

				//Send mail to client
				$to_find = [
					'{{site_url}}',
					'{{username}}'
				];

				$to_replace = [
					SITE_URL,
					$get_user['username']
				];

				$mailContent  = str_replace($to_find, $to_replace, $mailContent);

				try {
					APPUP::sib_mail(
						$user_email,
						$user_email,
						$wanted_email->subject,
						$mailContent
					);
				} catch (Exception $e) {
					throw new Exception($e->getMessage(), 40600);
				}
			}
		}

		//If it's NOT Extra
		if ($userPurchase->bought_plan != 99) {
			$event = json_decode($userPurchase->event, true);

			if ($event['type'] == 'invoice.paid' || $event['type'] == 'checkout.session.completed') {
				//Check if we have a father
				if (!empty($userPurchase->referral)) {
					$ref_unique_id = str_rot13($userPurchase->referral);

					$find_father = $db->query("SELECT id FROM user WHERE unique_id='$ref_unique_id'")->fetch(PDO::FETCH_ASSOC);
					if (!empty($find_father)) {
						$father = $find_father['id'];
					}
				}

				$passlength = 8;
				$alphabet = 'abcdefghkmnpqrstuvwxyzABCDEFGHKMNPQRSTUVWXYZ23456789@#%*$@?=+';

				$pass = array();
				$alphaLength = strlen($alphabet) - 1;
				for ($i = 0; $i < $passlength; $i++) {
					$n = rand(0, $alphaLength);
					$pass[] = $alphabet[$n];
				}
				$the_password = implode($pass);

				$user_username = addslashes($userPurchase->customer_name);
				$user_email = $userPurchase->customer_email;
				$user_password = password_hash(implode($pass), PASSWORD_BCRYPT);

				$user_member_until = $member_until;
				$user_max_annonces = $userPurchase->nb_annonces;
				$active_plan = $userPurchase->bought_plan;

				$unique_id = APPUP::generateUUIDSafe();

				if ($active_plan == 1) {
					$user_max_annonces = 100;
				}

				if (empty($get_user)) {

					if (!empty($father)) {
						$db->query("INSERT INTO user (unique_id, username, email, password, stripe_id, member_until, max_annonces, father, active_plan) VALUES ('$unique_id', '$user_username', '$user_email', '$user_password', '$stripe_id', '$user_member_until', '$user_max_annonces', '$father', '$active_plan')");
					} else {
						$db->query("INSERT INTO user (unique_id, username, email, password, stripe_id, member_until, max_annonces, active_plan) VALUES ('$unique_id', '$user_username', '$user_email', '$user_password', '$stripe_id', '$user_member_until', '$user_max_annonces', '$active_plan')");
					}

					//Send mail bienvenue
					$wanted_email = Email::_nx_getOne(7, [], $db);

					$mailContent = $wanted_email->content;

					//Send mail to client
					$to_find = [
						'{{site_url}}',
						'{{username}}',
						'{{password}}'
					];

					$to_replace = [
						SITE_URL,
						$user_username,
						$the_password
					];

					$mailContent  = str_replace($to_find, $to_replace, $mailContent);

					try {
						APPUP::sib_mail(
							$user_email,
							$user_email,
							$wanted_email->subject,
							$mailContent
						);
					} catch (Exception $e) {
						throw new Exception($e->getMessage(), 40600);
					}

					if ($active_plan > 0) {
						switch ($active_plan) {
							case 1:
								$mail_to_send = 4;
								$brevo_list_id = 40;
								break;
							case 2:
								$mail_to_send = 5;
								$brevo_list_id = 36;
								break;
							case 3:
								$mail_to_send = 6;
								$brevo_list_id = 7; //35 sur le compte bloqué
								break;
						}

						//Add mail to good Brevo list
						if (!empty($brevo_list_id)) {
							APPUP::addToBrevoList($brevo_list_id, $user_email);
						}

						//Send mail confirm payment
						$wanted_email = Email::_nx_getOne($mail_to_send, [], $db);

						$mailContent = $wanted_email->content;

						//Send mail to client
						$to_find = [
							'{{site_url}}',
							'{{username}}'
						];

						$to_replace = [
							SITE_URL,
							$user_username
						];

						$mailContent  = str_replace($to_find, $to_replace, $mailContent);

						try {
							APPUP::sib_mail(
								$user_email,
								$user_email,
								$wanted_email->subject,
								$mailContent
							);
						} catch (Exception $e) {
							throw new Exception($e->getMessage(), 40600);
						}
					}


					$user_to_update = (int) $db->lastInsertId();
				} else {

					if (!empty($father)) {
						$db->query("UPDATE user SET max_annonces='$user_max_annonces', stripe_id='$stripe_id' active_plan='$active_plan', father='$father', member_until='$user_member_until' WHERE id='$user_to_update'");
					} else {
						$db->query("UPDATE user SET max_annonces='$user_max_annonces', stripe_id='$stripe_id', active_plan='$active_plan', member_until='$user_member_until' WHERE id='$user_to_update'");
					}
				}
			}
		}
	}
}
