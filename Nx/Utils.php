<?php

namespace Nx {

class Utils {

  public static function  prefered_language ($available_languages,$http_accept_language="auto") {
      // if $http_accept_language was left out, read it from the HTTP-Header
      if ($http_accept_language == "auto") $http_accept_language = isset($_SERVER['HTTP_ACCEPT_LANGUAGE']) ? $_SERVER['HTTP_ACCEPT_LANGUAGE'] : '';

      preg_match_all("/([[:alpha:]]{1,8})(-([[:alpha:]|-]{1,8}))?"."(\s*;\s*q\s*=\s*(1\.0{0,3}|0\.\d{0,3}))?\s*(,|$)/i", $http_accept_language, $hits, PREG_SET_ORDER);

      // default language (in case of no hits) is the first in the array
      $bestlang = $available_languages[0];
      $bestqval = 0;

      foreach ($hits as $arr) {
          // read data from the array of this hit
          $langprefix = strtolower ($arr[1]);
          if (!empty($arr[3])) {
              $langrange = strtolower ($arr[3]);
              $language = $langprefix . "-" . $langrange;
          }
          else $language = $langprefix;

          $qvalue = 1.0;

          if (!empty($arr[5])) $qvalue = floatval($arr[5]);

          // find q-maximal language
          if (in_array($language,$available_languages) && ($qvalue > $bestqval)) {
              $bestlang = $language;
              $bestqval = $qvalue;
          }
          // if no direct hit, try the prefix only but decrease q-value by 10% (as http_negotiate_language does)
          else if (in_array($langprefix,$available_languages) && (($qvalue*0.9) > $bestqval)) {
              $bestlang = $langprefix;
              $bestqval = $qvalue*0.9;
          }
      }

      return $bestlang;
  }

  public static function diffToText(Array $diff, $path = "") {
    $html = "";

    foreach($diff as $k => $v) {
      switch($k) {
        case "§§add§§":
          $html .= "<li><b>$path</b> : <i>ADD</i><pre>\n". htmlspecialchars(json_encode($v, JSON_PRETTY_PRINT)) ."</pre></li>";
          break;

        case "§§remove§§":
          $html .= "<li><b>$path</b> : <i>REMOVE</i><pre>\n". htmlspecialchars(json_encode($v, JSON_PRETTY_PRINT)) ."</pre></li>";
          break;

        case "§§change§§":
          $html .= "<li><b>$path</b> : <i>CHANGE</i><pre>\n". htmlspecialchars(json_encode($v, JSON_PRETTY_PRINT))
                . "</pre><i>PREVIOUSLY</i><pre>\n". htmlspecialchars(json_encode($diff['§§was§§'], JSON_PRETTY_PRINT))
                ."</pre></li>";
          break;

        case "§§was§§":
          break;

        default:
          $html .= self::diffToText($v, $path ."/$k");
          break;

      }
    }

    return $html;

  }

  public static function deep_diff(Array $new, Array $old) {
    $changes = [];
    
    $changes['§§add§§'] = array_diff_key($new, $old);
    $changes['§§remove§§'] = array_diff_key($old, $new);

    $new = array_intersect_key($new, $old);
    $old = array_intersect_key($old, $new);

    $c2 = [];
    foreach($new as $k => $v) {
      

      if(is_array($v)) {
      //   var_dump($v);
      //   var_dump($old[$k]);
      // die();
        $c2[$k] = self::deep_diff($v, $old[$k]);
        $new[$k] = $old[$k] = 1;
      }
    }

    reset($new);
    if(is_numeric(key($new))) {
      $changes['§§change§§'] = array_diff($new, $old);
    }
    else {
      $changes['§§change§§'] = array_diff_assoc($new, $old);
      $changes['§§was§§'] = array_intersect_key($old, $changes['§§change§§']);
    }
    $changes = array_merge_recursive($changes, $c2);

    return array_filter($changes, 'count');

  }


}




}


?>
