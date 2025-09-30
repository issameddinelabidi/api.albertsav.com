<?php
class GuideLog implements \JsonSerializable
{
	use \Nx\RestAPI\Traits\GuideLog {
		_nx_sqlForList as __nx_sqlForList;
		_nx_sqlForDelete as __nx_sqlForDelete;
		_nx_sqlForUpdate as __nx_sqlForUpdate;
		_nx_sqlForCreate as __nx_sqlForCreate;
		_nx_sqlForGet as __nx_sqlForGet;
	}

	/**
	 * @access_level: 0
	 **/
	protected static function _nx_sqlForList(array &$params = array())
	{
		return self::__nx_sqlForList($params);
	}

	/**
	 * @access_level: 0
	 **/
	protected static function _nx_sqlForDelete(&$id, array $acl_condition = array())
	{
		return self::__nx_sqlForDelete($id, $acl_condition);
	}

	/**
	 * @access_level: 0
	 **/
	protected static function _nx_sqlForUpdate($id, array  &$params, array $acl_condition = array())
	{
		return self::__nx_sqlForUpdate($id, $params, $acl_condition);
	}

	/**
	 * @access_level: 0
	 **/
	protected static function _nx_sqlForCreate(array  &$params)
	{
		$params['unique_id'] = APPUP::generateUUIDSafe();
		return self::__nx_sqlForCreate($params);
	}

	/**
	 * @access_level: 0
	 **/
	protected static function _nx_sqlForGet(&$id, array $params = array(), array $acl_condition = array())
	{
		return self::__nx_sqlForGet($id, $params, $acl_condition);
	}

	//S'il faut faire une action une fois l'item crée
	protected static function _nx_postCreate(GuideLog $GuideLog)
	{
		$db = \Nx\DI::get('db');

		$annonce_unique_id = $GuideLog->annonce_unique_id;
		$ticket_content = $GuideLog->comment;

		$get_mail = $db->query("SELECT u.email, u.notification_tickets_allowed FROM user u left join annonces a on a.user_unique_id=u.unique_id WHERE a.unique_id='$annonce_unique_id'")->fetch(PDO::FETCH_ASSOC);

		if (!empty($get_mail['notification_tickets_allowed'])) {
			$ticket_link = SITE_URL . '/gticket_public/' . $GuideLog->unique_id;

			$wanted_email = Email::_nx_getOne(9, [], $db);

			$mailContent = $wanted_email->content;

			//Send mail to client
			$to_find = [
				'{{site_url}}',
				'{{ticket_content}}',
				'{{ticket_content}}',
				'{{ticket_link}}'
			];

			$to_replace = [
				SITE_URL,
				$ticket->content,
				$ticket_content,
				$ticket_link
			];

			$mailContent  = str_replace($to_find, $to_replace, $mailContent);

			try {
				APPUP::sib_mail(
					$get_mail['email'],
					$get_mail['email'],
					$wanted_email->subject,
					$mailContent
				);
			} catch (Exception $e) {
				throw new Exception($e->getMessage(), 40600);
			}
		}
	}
	//protected function _nx_hide(Array $vars) { return $vars; }
}
