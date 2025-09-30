<?php
class Event implements \JsonSerializable
{
  use \Nx\RestAPI\Traits\Event {
    _nx_sqlForList as __nx_sqlForList;
    _nx_sqlForDelete as __nx_sqlForDelete;
    _nx_sqlForUpdate as __nx_sqlForUpdate;
    _nx_sqlForCreate as __nx_sqlForCreate;
    _nx_sqlForGet as __nx_sqlForGet;
  }

  /**
   * @access_level: 100
   **/
  protected static function _nx_sqlForList(array &$params = array())
  {
    return self::__nx_sqlForList($params);
  }

  /**
   * @access_level: 100
   **/
  protected static function _nx_sqlForDelete(&$id, array $acl_condition = array())
  {
    return self::__nx_sqlForDelete($id, $acl_condition);
  }

  /**
   * @access_level: 100
   **/
  protected static function _nx_sqlForUpdate($id, array  &$params, array $acl_condition = array())
  {
    return self::__nx_sqlForUpdate($id, $params, $acl_condition);
  }

  /**
   * @access_level: 100
   **/
  protected static function _nx_sqlForCreate(array  &$params)
  {
    return self::__nx_sqlForCreate($params);
  }

  /**
   * @access_level: 100
   **/
  protected static function _nx_sqlForGet(&$id, array $params = array(), array $acl_condition = array())
  {
    return self::__nx_sqlForGet($id, $params, $acl_condition);
  }


  //protected function _nx_hide(Array $vars) { return $vars; }

  protected static function _nx_postCreate(Event $event)
  {
    //Récupérer l'auth token de l'user associé à l\'event reçu
    $db = \Nx\DI::get('db');
    $me = \Nx\DI::get('user');


    $user_unique_id = $event->user_unique_id;
    $get_user = $db->query("SELECT * FROM user WHERE unique_id='$user_unique_id'")->fetch(PDO::FETCH_ASSOC);

    $auth_token = $get_user['beds24_auth_token'];

    $booking_id = $event->booking_id;

    if ($me->access_level < 100) {
      throw new Exception("Not allowed to perform webhook", 30049);
    }

    $get_booking = Booking::_nx_getList(['fields' => 'id,booking_id,property_id', 'filter' => ['booking_id,eq,' . $booking_id]], $db);


    $current_booking = APPUP::beds24Call('bookings?id=' . $booking_id, $auth_token);

    if (empty($current_booking)) {
      throw new Exception("Unable to fetch booking", 30050);
    }

    $booking_data = $current_booking->data[0];

    try {
      $bk = new Booking;

      if (!empty($get_booking)) {
        $bk->id = $get_booking[0]->id;
      }

      $bk->channel_id = 1;
      $bk->user_unique_id = $user_unique_id;
      $bk->property_id = $booking_data->propertyId;
      $bk->booking_id = $booking_id;
      $bk->first_name = $booking_data->firstName;
      $bk->last_name = $booking_data->lastName;
      $bk->platform = $booking_data->referer;
      $bk->phone = $booking_data->phone;
      $bk->booking_start_date = $booking_data->arrival;
      $bk->booking_end_date = $booking_data->departure;

      $bk->save($db);

      $property_id = $booking_data->propertyId;
    } catch (Exception $e) {
      var_dump($e);
      die();

      // throw new Exception("Unable to add booking in DB", 30051);
    }

    //We have our booking_id and property_id
    $get_booking_messages = APPUP::beds24Call('bookings/messages?bookingId=' . $booking_id . '&propertyId=' . $property_id, $auth_token);

    try {
      if (!empty($get_booking_messages->data)) {
        $messages_data = array_reverse($get_booking_messages->data);

        if (!empty($messages_data)) {

          //get current booking messages in DB
          $db_booking_messages = array_column(BookingMessage::_nx_getList(['filter' => ['booking_id,eq,' . $booking_id]], $db), 'message_id');
          $beds24_messages_ids = array_column($messages_data, 'id');

          $beds24_messages_ids = array_map('strval', $beds24_messages_ids);

          $missing_messages = array_diff($beds24_messages_ids, $db_booking_messages);

          if (!empty($messages_data)) {
            foreach ($messages_data as $message) {
              if (in_array($message->id, $missing_messages)) {
                // Create a DateTime object from the input date string
                $date = new DateTime($message->time);

                $parisTimeZone = new DateTimeZone('Europe/Paris');
                $date->setTimezone($parisTimeZone);

                $sending_date = $date->format('Y-m-d H:i:s');

                $bm = new BookingMessage;
                $bm->message_id = $message->id;
                $bm->booking_id = $message->bookingId;
                $bm->message = trim($message->message);
                $bm->author = $message->source;

                if ($message->source == 'host') {
                  $bm->is_read = 1;
                }

                $bm->message_date = $sending_date;
                $bm->save($db);
              }
            }
          }
        }
      }
    } catch (Exception $e) {
      throw new Exception("Unable to add handle messages for the booking", 30051);
    }

    $event_id = $event->id;
    $db->query("UPDATE events SET is_processed=1 WHERE id=$event_id");

    return true;
  }

  /**
   * test
   * @access_level: 0
   * @return bool Bought or not
   **/
  static public function test()
  {
    die('On est dans test event');
  }

  /**
   * Get previous Bookings
   * @access_level: 0
   * @return bool Bought or not
   **/
  public function getPreviousBookings()
  {

    $db = \Nx\DI::get('db');

    $auth_token = APPUP::getAuthToken(REFRESH_TOKEN);

    //Get from beds24 then create new booking
    $booking_list = APPUP::beds24Call('bookings?arrivalTo=2024-06-13', $auth_token);

    if (empty($booking_list)) {
      throw new Exception("No bookings found", 30050);
    }

    foreach ($booking_list->data as $booking_data) {

      try {
        $bk = new Booking;

        if (!empty($get_booking)) {
          $bk->id = $get_booking[0]->id;
        }

        $bk->booking_id = $booking_data->id;
        $bk->property_id = $booking_data->propertyId;
        $bk->room_id = $booking_data->roomId;
        $bk->status = $booking_data->status;
        $bk->arrival_date = $booking_data->arrival;
        $bk->departure_date = $booking_data->departure;
        $bk->first_name = $booking_data->firstName;
        $bk->last_name = $booking_data->lastName;
        $bk->email = $booking_data->email;
        $bk->phone = $booking_data->phone;
        $bk->referer = $booking_data->referer;
        $bk->price = $booking_data->price * 100;
        $bk->deposit = $booking_data->deposit * 100;
        $bk->tax = $booking_data->tax * 100;
        $bk->fees = $booking_data->commission * 100;
        $bk->booked_at = substr($booking_data->bookingTime, 0, 10);
        $bk->save($db);
      } catch (Exception $e) {
        var_dump($e);
        die();

        throw new Exception("Unable to add booking in DB", 30051);
      }
    }

    return $booking_list;
  }
}
