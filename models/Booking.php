<?php
class Booking implements \JsonSerializable
{
  use \Nx\RestAPI\Traits\Booking {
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

  /**
   * Mark messages as read
   * @access_level: 0
   * @param string $messages_list list of ids
   * @return bool Bought or not
   **/
  public function markMessagesAsRead($messages_list)
  {
    $db = \Nx\DI::get('db');
    $me = \Nx\DI::get('user');

    $booking_id = $this->booking_id;
    $user_id = $me->id;
    $db->query("UPDATE bookings_messages SET is_read=1, read_by=$user_id WHERE booking_id='$booking_id' AND read_by=0");

    return true;
  }



	/**
	 * Mark messages as read
	 * @access_level: 0
	 * @param string $channel_item_id list of ids
	 * @return bool Bought or not
	 **/
	public function findAnnonce($channel_item_id)
	{
		$db = \Nx\DI::get('db');

		$annonces = $db->query("SELECT * FROM annonces_list WHERE channel_item_id='$channel_item_id'")->fetch(PDO::FETCH_ASSOC);

		if (!empty($annonces)) {
			return $annonces;
		} else {
			return [];
		}
	}

}
