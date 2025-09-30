<?php
class BookingMessage implements \JsonSerializable
{
	use \Nx\RestAPI\Traits\BookingMessage {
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

		APPUP::writeLog('POST en cours sur BookingMessage pour ' . $params['message_id']);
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




	protected static function _nx_postCreate(BookingMessage $BookingMessage)
	{
		APPUP::writeLog('------ POST effectué (ou non si existant) sur BM pour ' . $BookingMessage->message_id);

		$db = \Nx\DI::get('db');

		$allowed_users = [
			'thalamot.lcd@gmail.com',
			'szcompanyy@gmail.com',
			'moulycindy@gmail.com',
			'cabana.conciergerieloisirs@gmail.com',
			'contact@sleepinsouth.com',
			'contact@luxapart.fr ',
			'contact@hellobibi.fr',
			'gcb.immo38@gmail.com',
			'nicolas.stephant@ns-solutions-immo.com',
			'contact@iziguest.fr',
			'fanny@ma-cabotte.fr'
		];

		$allowed_users = array_map('trim', $allowed_users);

		$placeholders = implode(',', array_fill(0, count($allowed_users), '?'));

		$sql = "SELECT unique_id FROM user WHERE email IN ($placeholders)";
		$stmt = $db->prepare($sql);
		$stmt->execute($allowed_users);

		$allowed_unique_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

		$current_booking = Booking::_nx_getList(['filter' => ['booking_id,eq,' . $BookingMessage->booking_id]], $db);

		//Get related property with 
		$auto_answer_ai = $db->query("SELECT auto_answer_ai FROM configuration WHERE id=1")->fetch(PDO::FETCH_ASSOC)['auto_answer_ai'];
		$booking = $current_booking[0];

		if (!empty($auto_answer_ai)) {
			APPUP::writeLog('------ L\'IA est active : ON POURSUIT');
			$booking_id = $booking->booking_id;
			// var_dump($booking);
			// die();eenpe

			if (in_array($booking->user_unique_id, $allowed_unique_ids)) {
				APPUP::writeLog('------ L\'owner du logement est autorisé dans nos tests : ON POURSUIT');
				//Only for test booking
				// if ($booking->booking_id == '6283291') {


				$get_last_message = $db->query("SELECT * FROM bookings_messages WHERE booking_id='$booking_id' ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);

				APPUP::writeLog('------ On récupère le dernier message du booking_id:' . $booking_id);

				if ($get_last_message['author'] == 'guest') {
					APPUP::writeLog('------ Le dernier message provient d\'un guest  : ON POURSUIT');


					$property_id = $booking->property_id;

					if ($booking->channel_id == 2) {
						$compReq = "channel_item_id='$property_id'";
					} else {
						$compReq = "beds24_property_id='$property_id'";
					}

					$annonce = $db->query("SELECT unique_id,unique_reference,aprobation_rules,title,type,address,zipcode,city,country,size,floor,building_code,key_box_code,is_elevator,arrival_hour,leaving_hour,early_check_in,early_check_rules,late_check_out,late_check_rules,is_deposit,deposit_rules,deposit_refund,nb_couchages,is_other_equipement,is_other_reglement,extra_prestations,extra_prestations_details,is_self_entry,entry_guide_link,refund_political_link,is_parking,parking_possibilities,is_wifi,wifi_user,wifi_password,is_tv_code,tv_code,is_bags_deposit,bags_deposit_rules,trash_location,equipements_list,consommables_list,reglement_list,minimum_travel_duration,maximum_travel_duration,other_points,free_note,heater_type,
            is_other_clim,
            is_other_electric_dash,
            is_other_poi_around,
            is_other_tv_more_chanels,
            average_ttt,
            have_fan,
            bike_room_details,
            video_check_in,
            shop_link,
            recurring_answers
        FROM annonces WHERE $compReq LIMIT 1")->fetch(PDO::FETCH_ASSOC);

					if (empty($annonce)) {
						return [];
					} else {
						//Rajouter consommables
						$annonce['consommables'] = [];
						$annonce['reglement'] = [];
						$annonce['equipements'] = [];

						if (!empty($annonce['consommables_list'])) {
							$consommables_list = $annonce['consommables_list'];
							$annonce['consommables'] = $db->query("SELECT name_fr as name FROM consommables WHERE id IN ($consommables_list)")->fetchAll(PDO::FETCH_ASSOC);
						}

						//Rajouter consommables
						if (!empty($annonce['reglement_list'])) {
							$consommables_list = $annonce['reglement_list'];
							$annonce['reglement'] = $db->query("SELECT name_fr as name FROM reglement_interieur WHERE id IN ($consommables_list)")->fetchAll(PDO::FETCH_ASSOC);
						}
						//Rajouter equipements
						if (!empty($annonce['equipements_list'])) {
							$equipements_list = $annonce['equipements_list'];
							$annonce['equipements'] = $db->query("SELECT name_fr as name FROM equipements WHERE id IN ($equipements_list)")->fetchAll(PDO::FETCH_ASSOC);
						}

						$annonce['size'] = (int) $annonce['size'];
						$annonce['floor'] = (int) $annonce['floor'];
						$annonce['is_elevator'] = (int) $annonce['is_elevator'];
						$annonce['early_check_in'] = (int) $annonce['early_check_in'];
						$annonce['late_check_out'] = (int) $annonce['late_check_out'];
						$annonce['is_deposit'] = (int) $annonce['is_deposit'];
						$annonce['nb_couchages'] = (int) $annonce['nb_couchages'];
						$annonce['extra_prestations'] = (int) $annonce['extra_prestations'];
						$annonce['is_self_entry'] = (int) $annonce['is_self_entry'];
						$annonce['is_parking'] = (int) $annonce['is_parking'];
						$annonce['is_wifi'] = (int) $annonce['is_wifi'];
						$annonce['is_tv_code'] = (int) $annonce['is_tv_code'];
						$annonce['is_bags_deposit'] = (int) $annonce['is_bags_deposit'];

						$annonce['unique_id'] = $annonce['unique_id'];
						$annonce['unique_reference'] = (int) $annonce['unique_reference'];
						$annonce['address'] = $annonce['address'] . ' ' . $annonce['zipcode'] . ' ' . $annonce['city'] . ' ' . $annonce['country'];
						$annonce['size'] = $annonce['size'] . ' mètres carrés';
						$annonce['floor'] = ($annonce['floor'] == 1) ? 'Premier étage' : (($annonce['floor'] == 0) ? 'Rez-de-chaussée' : $annonce['floor'] . 'ème étage');
						$annonce['building_code'] = $annonce['building_code'];
						$annonce['key_box_code'] = $annonce['key_box_code'];
						$annonce['is_elevator'] = (!empty($annonce['is_elevator'])) ? 'Oui' : 'Non';
						$annonce['arrival_hour'] = $annonce['arrival_hour'];
						$annonce['leaving_hour'] = $annonce['leaving_hour'];
						$annonce['early_check_in'] = (!empty($annonce['early_check_in'])) ? 'Oui' : 'Non';
						$annonce['early_check_rules'] = (!empty($annonce['early_check_rules'])) ? $annonce['early_check_rules'] : null;
						$annonce['late_check_out'] = (!empty($annonce['late_check_out'])) ? 'Oui' : 'Non';
						$annonce['late_check_rules'] = (!empty($annonce['late_check_rules'])) ? $annonce['late_check_rules'] : null;
						$annonce['is_deposit'] = (!empty($annonce['is_deposit'])) ? 'Oui' : 'Non';
						$annonce['deposit_rules'] = (!empty($annonce['deposit_rules'])) ? $annonce['deposit_rules'] : null;
						$annonce['deposit_refund'] = (!empty($annonce['deposit_refund'])) ? $annonce['deposit_refund'] : null;
						$annonce['nb_couchages'] = $annonce['nb_couchages'] . ' couchages';
						$annonce['extra_prestations'] = (!empty($annonce['extra_prestations'])) ? 'Oui' : 'Non';
						$annonce['extra_prestations_details'] = (!empty($annonce['extra_prestations_details'])) ? $annonce['extra_prestations_details'] : null;
						$annonce['is_self_entry'] = (!empty($annonce['is_self_entry'])) ? 'Oui' : 'Non';
						$annonce['entry_guide_link'] = (!empty($annonce['entry_guide_link'])) ? $annonce['entry_guide_link'] : null;
						$annonce['refund_political_link'] = (!empty($annonce['refund_political_link'])) ? $annonce['refund_political_link'] : null;
						$annonce['is_parking'] = (!empty($annonce['is_parking'])) ? 'Oui' : 'Non';
						$annonce['parking_possibilities'] = (!empty($annonce['parking_possibilities'])) ? $annonce['parking_possibilities'] : null;
						$annonce['is_wifi'] = (!empty($annonce['is_wifi'])) ? 'Oui' : 'Non';
						$annonce['wifi_user'] = (!empty($annonce['wifi_user'])) ? $annonce['wifi_user'] : null;
						$annonce['wifi_password'] = (!empty($annonce['wifi_password'])) ? $annonce['wifi_password'] : null;
						$annonce['is_tv_code'] = (!empty($annonce['is_tv_code'])) ? 'Oui' : 'Non';
						$annonce['tv_code'] = (!empty($annonce['tv_code'])) ? $annonce['tv_code'] : null;
						$annonce['is_bags_deposit'] = (!empty($annonce['is_bags_deposit'])) ? 'Oui' : 'Non';
						$annonce['bags_deposit_rules'] = (!empty($annonce['bags_deposit_rules'])) ? $annonce['bags_deposit_rules'] : null;
						$annonce['trash_location'] = (!empty($annonce['trash_location'])) ? $annonce['trash_location'] : null;

						unset($annonce['consommables_list']);
						unset($annonce['reglement_list']);
						unset($annonce['equipements_list']);
						unset($annonce['key_box_code']);
					}

					$SH_API_KEY_AI = 'f87b8025-8fe7-4ff5-a2bf-00811885d9c1';
					$ia_user_id = 1009;

					if ($BookingMessage->author == 'guest') {
						APPUP::writeLog('------ Le message qui vient d\'être envoyé est bien from guest  : ON POURSUIT');

						$get_sensitive_words = SensitiveWord::_nx_getOne(1, [], $db);
						if (!empty($get_sensitive_words)) {
							$sensitive_words = explode(PHP_EOL, $get_sensitive_words->content);

							$found = false;
							foreach ($sensitive_words as $word) {
								if (preg_match('/\b' . preg_quote($word, '/') . '\b/i', $BookingMessage->message)) {
									$found = true;
									break;
								}
							}

							//Si on trouve un mot sensible
							if ($found) {
								return true;
							}
							APPUP::writeLog('------ Pas de mot sensible repéré : ON POURSUIT');

							//Get previous messages to create the thread :
							$all_messages = BookingMessage::_nx_getList(['filter' => ['booking_id,eq,' . $BookingMessage->booking_id]], $db);
							APPUP::writeLog('------ Récupération des anciens messages pour la génération du thread');
							$thread = '';
							$first = true;

							if (!empty($all_messages)) {
								foreach ($all_messages as $msg) {
									$author = ($msg->author === 'host') ? 'le propriétaire' : 'le voyageur';
									$text = trim($msg->message);

									$mess_date = date('d/m/Y', strtotime($msg->message_date));
									$mess_hour = date('H:i:s', strtotime($msg->message_date));

									// if ($first) {
									// 	$thread .= "--- Premier message envoyé par $author le $mess_date à $mess_hour : $text\n";
									// 	$first = false;
									// } else {
									// 	$thread .= "--- Message envoyé par $author le $mess_date à $mess_hour : $text\n";
									// }
									$thread .= "--- Message envoyé par $author le $mess_date à $mess_hour : $text\n";
								}
							}

							$booking_data = [
								'first_name' => $booking->first_name,
								'last_name' => $booking->last_name,
								'booking_start_date' => $booking->booking_start_date,
								'booking_end_date' => $booking->booking_end_date
							];

							$api_array = [
								'nomVoyageur' => $booking->first_name . ' ' . $booking->last_name,
								'messageThread' => $thread,
								'listingData' => $annonce,
								'bookingData' => $booking_data
							];

							APPUP::writeLog('------ Thread + data à envoyer à l\API IA prêts');


							// Initialisation de cURL
							$ch = curl_init('https://albert.superhote.com/automatic-answer');

							// Configuration de la requête
							curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
							curl_setopt($ch, CURLOPT_POST, true);

							// Envoi du body au format JSON
							curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($api_array));

							// Ajout des headers
							curl_setopt($ch, CURLOPT_HTTPHEADER, [
								'Content-Type: application/json',
								'x-api-key: ' . $SH_API_KEY_AI
							]);

							// Exécution de la requête
							$response = curl_exec($ch);

							// Gestion des erreurs
							if (curl_errno($ch)) {
								echo 'Erreur cURL : ' . curl_error($ch);
								APPUP::writeLog('------ Erreur appel IA reçue ' . curl_error($ch));
							} else {
								echo 'Réponse : ' . $response;
								APPUP::writeLog('------ Réponse IA reçue ' . $response);
							}

							// Fermeture de la session cURL

							curl_close($ch);

							$sh_response = json_decode($response, true);

							// var_dump($sh_response);
							// die();

							//If score is ok, create a new bookingMessage
							if ($sh_response['confidence_score'] > 7) {
								APPUP::writeLog('------ Confidence score > 7 : ON POURSUIT');
								//Send Message to right channel
								$token = [
									'booking_id' => $BookingMessage->booking_id,
									'message' => $sh_response['message'],
									'agent_id' => $ia_user_id
								];


								$booking_id = $token['booking_id'];
								$get_booking = $db->query("SELECT * FROM bookings WHERE booking_id='$booking_id'")->fetch(PDO::FETCH_ASSOC);

								APPUP::writeLog('------ On récupère le channel id du booking');

								switch ($get_booking['channel_id']) {
									//Handle Beds24
									/*
									case 1:

										$user_unique_id = $get_booking['user_unique_id'];
										$get_user = $db->query("SELECT * FROM user WHERE unique_id='$user_unique_id'")->fetch(PDO::FETCH_ASSOC);

										$auth_token = $get_user['beds24_auth_token'];

										$message = $token['message'];
										$booking_id = $token['booking_id'];

										$stmt = $db->prepare("SELECT * FROM bookings_messages WHERE booking_id = :booking_id AND message = :message ORDER BY id DESC LIMIT 0, 30");
										$stmt->bindParam(':booking_id', $booking_id);
										$stmt->bindParam(':message', $message);
										$stmt->execute();
										$last_messages = $stmt->fetchAll(PDO::FETCH_ASSOC);


										if (empty($last_messages)) {
											$params = [
												[
													'bookingId' => $booking_id,
													'message' => $token['message']
												]
											];

											try {
												APPUP::beds24Message($auth_token, $params);
											} catch (Exception $e) {
												// throw new Exception($e->getMessage(), 40003);
											}
										}

										return true;
										break;
										*/

									//Handle Superhote
									case 2:
										APPUP::writeLog('------ Booking Type SH');
										$bearer = $db->query("SELECT sh_bearer FROM configuration WHERE id=1")->fetch(PDO::FETCH_ASSOC)['sh_bearer'];
										APPUP::writeLog('------ SH Bearer récupéré depuis /Config');

										$bearer_header = 'Authorization:Bearer ' . $bearer;
										$head = [
											$bearer_header,
											'Content-Type: application/json'
										];

										switch ($get_booking['platform']) {
											case 'Airbnb.com':
												$type = 'airbnb';
												break;

											default:
												$type = 'mail';
												break;
										}

										$params = [
											'booking_id' => $token['booking_id'],
											'message' => $token['message'],
											'type' => $type
										];

										APPUP::writeLog('------ SH POST param pret');


										$api_url = 'https://albert.superhote.com/';
										$endpoint = 'messages';
										$query_type = 'POST';


										APPUP::writeLog('------ Debut appel Curl SH');
										//Superhote Connexion
										$curl = curl_init($api_url . $endpoint);
										curl_setopt($curl, CURLOPT_HEADER, 1);
										curl_setopt($curl, CURLOPT_HTTPHEADER, $head);
										curl_setopt($curl, CURLOPT_CUSTOMREQUEST, $query_type);

										if (!empty($params)) {
											curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($params));
										}

										curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
										$resp = curl_exec($curl);
										curl_close($curl);

										$resp = trim(str_replace("HTTP/1.1 100 Continue", "", $resp));

										list($headers, $content) = preg_split("/\n\s*?\n/m", $resp, 2);

										$result = json_decode(trim($content), true);

										APPUP::writeLog('------ Message envoyé via l\'API SH');
										APPUP::writeLog('------ REPONSE SH : ' . $resp);

										/*
										APPUP::writeLog('On pull à nouveau les messages pour être up to date');
										//Get  messages du current booking
										$current_booking_id = $token['booking_id'];
										$booking_messages_ids = $db->query("SELECT message_id FROM bookings_messages WHERE booking_id='$current_booking_id' ORDER BY id DESC")->fetchAll(PDO::FETCH_COLUMN);

										$booking_messages = APPUP::shCurl('bookings/' . $current_booking_id . '/messages', $bearer_header);

										$unprocess_booking = false;

										//Foreach messages
										foreach ($booking_messages as $message) {
											//Check message to add it or not
											if (!empty($booking_messages_ids) && in_array($message['message_id'], $booking_messages_ids)) {
												APPUP::writeLog('Pas de nouveaux messages, on peut skip');
												continue;
											} else {
												APPUP::writeLog('On crée un nouveau Booking Message (depuis Booking Message car nouveau message)');
												// die('On cree le mess');
												//Send messages in DB
												try {
													$mess = new BookingMessage;
													$mess->booking_id = $current_booking_id;
													$mess->message_id = $message['message_id'];

													//Check if user or guest
													if ($message['from'] == 'user') {
														$mess->author = 'host';
														$mess->is_read = 1;
														$mess->answered_with_ai = 1;
													} else {
														$mess->author = 'guest';
														$unprocess_booking = true;
													}
													$mess->read_by = $ia_user_id;

													$mess->message = $message['message'];
													$mess->message_date = $message['created_at'];

													$mess->save($db);
												} catch (Exception $e) {
												}
											}
										}
											*/
										break;

									default:
										APPUP::writeLog('------ Booking Type AUTRE');
										break;
								}
							} else {
								APPUP::writeLog('------ Confidence score LOW');
							}
						} else {

							APPUP::writeLog('------ MOT SENSIBLE, ON STOP');
						}
					}
				}
			}
		} else {
			APPUP::writeLog('------ IA inactive, on skip.');
		}
	}
}
