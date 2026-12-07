<?php 

function utilityForm($user, $foundData) {
  $out = "";
  $frontEndJs = gvfa("front_end_js", $foundData);
  if(array_key_exists("form", $foundData)){
    $out .= "<div class='issuesheader'>" . $foundData["label"]. "</div>";
    $out .= "<div>" . $foundData["description"] . "</div>";
    $mergedData =  $foundData["form"];
    

    $form = genericForm($mergedData, "Run", "Running " . $foundData["label"]);
    $confirmJs = "";
    if(gvfa("skip_confirmation", $foundData) === false) {
      $confirmJs  = "onclick=\"return(confirm('Are you sure you want to run " . $foundData["label"] . "?'))\"";
    }
    $runOverride = gvfa("run_override", $foundData);
    if($runOverride){
      $runOverride = tokenReplace($runOverride, $user);
      $form = str_replace("value='Run' type='submit'/>", "value='Run' type='button'  onclick='return(" . $runOverride  . ")'/>", $form);
    } else {
      $form = str_replace("value='Run' type='submit'/>", "value='Run' type='submit'  " . $confirmJs  . "/>", $form);
    }
    
    $out .= $form;
  } else if($frontEndJs) {
      $out .= "\n<div id='utilityDiv'></div>\n";
      $out .= "\n<script>\n";
      $out .=  $frontEndJs . ";";
      $out .= "\n</script>\n";
  }
  return $out;
}

//useful if you can't get sendmail working on this server
function remoteEmail($recipient, $message, $subject) {
  global $remoteEmailPassword;
  global $remoteEmailUrl;
  if($remoteEmailUrl) {
    $postData = [
      "password" => $remoteEmailPassword, //used to make sure your email sender elsewhere isn't used by spammers
      "email" => $recipient,
      "subject" => $subject,
      "body" => $message
    ];
    $url = $remoteEmailUrl;
    $ch = curl_init();

    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData)); // Convert data to query string
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); // Return the response
    $response = curl_exec($ch);
    curl_close($ch);
  } else {
    //if we don't have remote email set up, just use regular PHP mail
    $response = mail($recipient,  $subject, $message);
  }
  return $response;
}


function forgotPassword() {
  $out = "<div><a href='?action=login'>Normal login</a></div>";
  $formData = array(
    [
	    'label' => 'What is your email?',
      'name' => 'email',
      'type' => 'text'
	  ],
    [
	    'label' => 'Your email',
      'name' => 'action',
      'type' => 'hidden',
      'value' => "forgotpassword"
	  ]
  );
  $form = genericForm($formData, "Reset Password", "Resetting Password");
 
  $out .= "\n<div id='utilityDiv'>Forgot your password?</div>\n";
  $out .= $form;
  $out .= "\n<div id='utilityDiv'></div>\n";
  return $out;
}

function sendPasswordResetEmail($email){
  Global $conn;
  $token = sprintf("%08x", random_int(0, 0xFFFFFFFFFFFF));
  $sql = "UPDATE user  SET reset_password_token ='" . mysqli_real_escape_string($conn, $token) . "' WHERE email = '" . mysqli_real_escape_string($conn, $email) . "'";
  $result = mysqli_query($conn, $sql);
  $emailBody = "Follow this link to reset your password:\n\r\n\r ";
  $emailBody .= getCurrentUrl() . "&token=" . $token . "&email=" . $email;
  return remoteEmail($email, $emailBody, "Reset Your Email on " . $_SERVER['SERVER_NAME']);
  //echo $emailBody;
}

function changePasswordForm($email, $token, $errors){
  $out = "";
  $formData = array(
    [
	    'label' => 'password',
      'name' => 'password',
      'type' => 'password',
      'error' => gvfa("password", $errors),
	  ],
    [
      'label' => 'password (again)',
      'name' => 'password2',
      'type' => 'password'
	  ],
    [
      'name' => 'token',
      'type' => 'hidden',
      'value' => $token
	  ],
    [
      'name' => 'email',
      'type' => 'hidden',
      'value' => $email
	  ]
  );
  $form = genericForm($formData, "Change Password", "Changing Password");
  $out = "\n<div id='utilityDiv'>Change your password</div>\n";
  $out .= $form;
  $out .= "\n<div id='utilityDiv'></div>\n";
  return $out;
}

function getCurrentUrl() {
  $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";
  $host     = $_SERVER['HTTP_HOST'];
  $uri      = $_SERVER['REQUEST_URI'];
  return "$protocol://$host$uri";
}

function doesUserHaveRole($user, $role) {
  if($role == "") {
    return true;
  }
  if(array_key_exists("role", $user)){
    if(gvfa("role", $user) == $role || strtolower(gvfa("role", $user)) == "admin" ) {
      return true;
    }
  }
  return false;
}

function getUtilityInfo($key){
  global $user;
  //echo $key;
  $data =  utilities("data");
  //var_dump($data);
  //echo "$" . $key . "$";
 
  $searchValue = $key;
  $resultArray = array_filter($data, function ($subData) use ($searchValue) {
      return $subData["key"] == $searchValue;
  });
  $foundData = reset($resultArray);
 
  return $foundData;
}

function bodyWrap($content, $user, $deviceId, $poser = null) {
  global $timezone;
  $out = "<!doctype html>";
  $out .= "<html>\n";
  $out .= "<head>\n";
  $out .= '<link rel="icon" type="image/x-icon" href="./favicon.ico" />';

  $siteName = "Remote Controller";
  $version = filemtime("./index.php");
  $out .= "<script>window.timezone ='" .  $timezone . "'</script>\n";
  $out .= "<script src='tablesort.js?version=" . urlencode($version) . "'></script>\n";
  $out .= "<script src='tool.js?version=" . urlencode($version) . "'></script>\n";
  $out .= "<link rel='stylesheet' href='tool.css?version=" . urlencode($version) . "'>\n";
  $out .= "<title>" . $siteName . "</title>\n";
  $out .= "</head>\n";
  $out .= "<body>\n";
  $out .= topmostNav();
  $out.= "<div class='logo'>" . $siteName . "</div> \n";

  $out .= "<div class='waitingouter' id='waitingouter'><div class='waiting' id='waiting'><img width='200' height='200' src='./images/signs.gif'></div><div id='waitingmessage' class='waitingmessage'>Waiting...</div></div>\n";
  $out .= "<div class='outercontent'>\n";
  
  $out .= loginIndication($user, $poser);
	$out .= "<div>\n";
 
  $out .= "<div class='devicedescription'>";
 
  $out .= "</div>";
	$out .= tabNav($user);
 
  $out .= "<div class='innercontent'>\n";
  $out .= $content;
  $out .= "</div>\n";
  $out .= "</div>\n";
  $out .= "</div>\n";
  $out .= "</body>\n";
  $out .= "</html>\n";
  return $out;
}

function loginIndication($user, $poser) {
  $out = "";
  $poserString = "";
  if($user) {
    if($poser) {
      $poserString = " posing as <span class='poserindication'>" . userDisplayText($poser) . "</span> (<a href='?action=disimpersonate'>unpose</a>)";

    }
    $out .= "<div class='loggedin'>You are logged in as <b><a href='?table=user&user_id=" . $user["user_id"] . "'>" . userDisplayText($user) . "</a></b>" .  $poserString . "  on " . $user["name"] . " <div class='basicbutton'><a href=\"?action=logout\">logout</a></div></div>\n";
	}
	else
	{
    //$out .= "<div class='loggedin'>You are logged out.  </div>\n";
	} 
  return $out;

}

function filterCommasAndDigits($input) {
  // Use a regular expression to keep only commas and digits
  return preg_replace('/[^,\d]/', '', $input);
}

function filterStringForSqlEntities($input, $strict = false) {
  // Replace characters that are not letters, numbers, dashes, underscores, commas, or parentheses with an empty string
  $filtered = preg_replace('/[^a-zA-Z0-9\_]/', '', $input);
  if(!$strict){
    $filtered = preg_replace('/[^a-zA-Z0-9\-_(),]/', '', $input);
  }
  return $filtered;
}

function autoLogin() {
  Global $cookiename;
  Global $tenantCookieName;
  //var_dump($_COOKIE);
  if(!isset($_COOKIE[$cookiename]) || !isset($_COOKIE[$tenantCookieName])) {
    //die("wuuup");
    return false;
  } else {
   $cookieValue = $_COOKIE[$cookiename];
   
   $email = siteDecrypt($cookieValue);
   $tenantId = siteDecrypt($_COOKIE[$tenantCookieName]);
 
   if(strpos($email, "@") > 0){
      return getUser($email, $tenantId);
      
   } else {
      return  false;
   }
  }
}

//generate manifest JSON dynamically based on the location we are at, with the ability to subsitute in other icons, etc.
function manifestJson($name = "", $shortName = "", $startUrl = "dashoard.php", $icon = "lightbulb.png", $bgColor = "#ffffff", $themeColor = "#2196f3") {
  // Determine the current page URL path and query string
  // $startUrl = $_SERVER['REQUEST_URI'];
  // Build the manifest array
  $manifest = [
      "name" => $name,
      "short_name" => $shortName,
      "start_url" => $startUrl,
      "display" => "standalone",
      "background_color" => $bgColor,
      "theme_color" => $themeColor,
      "icons" => [
          [
              "src" => $icon,
              "sizes" => "192x192",
              "type" => "image/png"
          ],
          [
              "src" => $icon,
              "sizes" => "512x512",
              "type" => "image/png"
          ]
      ]
  ];
  // Set appropriate headers and output JSON
  header('Content-Type: application/json');
  echo json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
  die();
}
 
function disImpersonate() {
	Global $poserCookieName;
	setcookie($poserCookieName, "");
	return false;
}

function logOut() {
	Global $cookiename;
  Global $tenantCookieName;
  setcookie($cookiename, "");
	setcookie($tenantCookieName, "");
	return false;
}
 
function loginForm() {
  $out = "";
  $out .= "<form method='post' name='loginform' id='loginform'>\n";
  $out .= "<strong>Login here:</strong>  email: <input name='email' type='text'>\n";
  $out .= "password: <input name='password' type='password'>\n";
  $out .= "<input name='tenant_id' value='" . gvfa("tenant_id", $_GET). "' type='hidden'>\n";
  $out .= "<input name='action' value='login' type='submit'>\n";
  $out .= "<div> or  <div class='basicbutton'><a href=\"tool.php?table=user&action=startcreate\">Create Account</a></div> (<a href=\"tool.php?action=forgotpassword\">Forgot password?</a>) </div>\n";
  $out .= "</form>\n";
  return $out;
}

function newUserForm($error = NULL, $encryptedTenantId = NULL) {
	$formData = array(
  [
    'label' => 'full name',
    'name' => 'full_name',
    'value' => gvfa("full_name", $_POST), 
    'error' => gvfa('full_name', $error)
  ],
  [
    'label' => 'email',
    'name' => 'email',
    'value' => gvfa("email", $_POST), 
    'error' => gvfa('email', $error)
  ],
  [
    'title' => 'password',
    'name' => 'password',
    'type' => 'password',
    'value' => gvfa("password", $_POST), 
    'error' => gvfa('error', $error)
  ],
  [
    'label' => 'password (again)',
    'name' => 'password2',
    'type' => 'password',
    'value' => gvfa("password2", $_POST),
    'error' => gvfa('password2', $error)
	 ]

	);
  if($encryptedTenantId) {
    if(!$encryptedTenantId) {
      $encryptedTenantId = gvfw("encrypted_tenant_id");
    }
    $formData[] =   [
      'name' => 'encrypted_tenant_id',
      'type' => 'hidden',
      'value' =>  $encryptedTenantId,
      'error' => gvfa('encrypted_tenant_id', $error)
    ];
  }
  $out = genericForm($formData, "create user");
  $out.= "<div style='padding-left:180px'><a href='?action=login'>Go back to login</a></div>";
  return $out;
}

function presentList($data) {
  $out = "<ul class='utilitylist'>\n";
  foreach ($data as $item) {
    $out .=  "<li>\n";
    if(array_key_exists('url', $item)){
      $url = $item['url'];
    } else if(array_key_exists('key', $item)) {
      $url = "?table=utilities&action=" . $item['key'];
    }
    $out .=  '<a href="' . $url . '">' . htmlspecialchars($item['label']) . '</a>';
    $out .=  ' - ' . htmlspecialchars($item['description']);
    $out .=  "\n</li>\n";
  }
  $out .=  "</ul>\n";
  return $out;
}

function camelCaseToWords($input) { //thanks, chatgpt!
  // Use a regular expression to add spaces before each uppercase letter
  $result = preg_replace('/(?<!^)([A-Z])/', ' $1', $input);
  // Convert the result to lowercase
  $result = strtolower($result);
  return $result;
}

function generateSubFormFromJson($parentKey, $jsonString, $template, $prefix = "") {
  //echo $template . "<BR>";
  $templateArray = (array)json_decode($template, true);
  //var_dump($templateArray);
  //var_dump($templateArray);
  // Decode the JSON string
  //var_dump($jsonString);
  $data = (array)json_decode($jsonString, true);
  if($templateArray && false){ //hmm, didn't end up doing this i guess
    $keysToAdd = array_diff_key($data, $templateArray);
  
    $data = $data + $keysToAdd;
  }
  // Start building the form
  // Generate form elements recursively
  //var_dump($data);
  //var_dump($template);
  return generateFormElements($parentKey, $data, $templateArray, $prefix);
}

function generateFormElements($parentKey, $data, $templateArray = [], $prefix = "") {
  //echo "<BR>prefix:" . $prefix . "<BR>";
  //var_dump($templateArray);
  $formElements = '<div class="genericform">';
  foreach ($templateArray as $item) {
      //echo "<BR>";
      //var_dump($item);
      //echo "<BR>";
      $key = gvfa("name", $item);
      $value = gvfa($key, $data);
      $count = 0;
      //var_dump($item);
      //echo "<P>";
 
      if(gvfa("template", $item)) {
        //ugh!!
          //echo $key . "^" . $prefix . "<BR>";
          if(array_key_exists($key, $data)) {
            if(is_array($data[$key])) {
              
              foreach($data[$key] as $dataArrayItem) {
                $item["value"] = $dataArrayItem;
                
                $formElements .= genericFormItem($item, null, $guessAtTable, $guessAtPk, $textAreaIds, null, $prefix  . $parentKey . "|" . $count . "|", $data);
                $count++;
              }
            }
          }
          $item["value"] = null; //also provide a form element to make a new one
          //echo "<BR>X<BR>" . $key;
          //echo "<BR>";
          //var_dump($item);
          //echo "<P>";
          //echo"<HR>";
          //var_dump(gvfa("template", $item));
          $formElements .= genericFormItem($item, null, $onSubmitManyToManyItems, $guessAtTable, $guessAtPk, $textAreaIds, null,  $data, $prefix . $parentKey . "|" . $count . "|");
      } else if (is_array($value)) {
          // Recursively generate form elements for arrays
          $formElements .= '<div class="genericformelementlabel" for="' . $key . '">' . camelCaseToWords($key) . "</div>\n";
          $templateArray = arrayFromJson(gvfa("template", $data));
          $formElements .= generateFormElements($key, $value, $templateArray, $prefix);

      } else {
          $columnCount = 0;
          $guessAtTable = "";
          $guessAtPk = "";
          $user = [];
          $textAreaIds = [];
          //templateArray contains info about all preferences, but we just need info for our item, which we get from $data
          if($key) {
            if(array_key_exists($key, $data)) {
              $item["value"] = $value;
            }
          }
          //var_dump($item);
          $formElements .= genericFormItem($item, $columnCount,  $onSubmitManyToManyItems, $guessAtTable, $guessAtPk, $textAreaIds, $user, $data, $prefix . $parentKey . "|");
          // Create an input field for non-array values
          /*
          $calculatedWidth = strlen($value) * 8;
          if($calculatedWidth < 150){
            $calculatedWidth = 150;
          }
          $formElements .= '<div class="genericformelementinput">';
          if($calculatedWidth > 900){
            $formElements .= '<textarea style="height:100px;width:' . $calculatedWidth. 'px"  type="text" name="' . $parentKey . "|" . $key . '" id="' . $key . '">' . htmlspecialchars($value)  .'</textarea>';

          } else {
            $formElements .= '<input style="width:' . $calculatedWidth. 'px"  type="text" name="' . $parentKey . "|" . $key . '" id="' . $key . '" value="' . htmlspecialchars($value) . '">';
          }
          $formElements .= "</div>";
          */
      }
      //$formElements .= '</div>';
  }
  $formElements .= "</div>\n";
  return $formElements;
}

function arrayFromJson($json) {
  if($json) {
    $result = json_decode($json, true);
    return $result;
  }
  return [];
}

//also returns pk by reference, and it is an array
function schemaArrayFromSchema($table, &$pk) {
  global $conn;
  $sql = "EXPLAIN " . $table;
  $pk = [];
  $result = mysqli_query($conn, $sql);
  $headerData = [];

  if ($result) {
    $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);

    foreach ($rows as $row) {
      $fieldName = $row["Field"];
      $type = "string";
      
      if ($row["Key"] == "PRI") {
        $pk[count($pk)] = $fieldName;
        // Only hide if the column is AUTO_INCREMENT
        if (strpos($row["Extra"], "auto_increment") !== false) {
          $type = "hidden";
        }
      }

      if ($row["Type"] == "tinyint(4)") {
        $type = "bool";
      }

      if (beginswith($row["Type"], "int") || beginswith($row["Type"], "decim") || beginswith($row["Type"], "float")) {
        $type = "number";
      }

      if ($fieldName != "tenant_id" || $table == "tenant") {
        $record = ["label" => $fieldName, "name" => $fieldName, "type" => $type, "autogenerated"=> true, "extra"=>gvfa("Extra", $row)];
        if ($type == "bool" || $type == "number") {
          $record["changeable"] = true;
        }
        $headerData[] = $record;
      }
    }
  }

  return $headerData;
}


function generateCsvContent(array $dataRows) {
  // Open a memory stream to store CSV data
  $output = fopen('php://temp', 'r+');
  // Get headers from the first row and write to CSV
  if (!empty($dataRows)) {
      fputcsv($output, array_keys($dataRows[0]));
  }
  // Write each row of data to CSV
  foreach ($dataRows as $row) {
      fputcsv($output, $row);
  }
  // Rewind the memory stream and fetch the contents
  rewind($output);
  $csvContent = stream_get_contents($output);
  // Close the memory stream
  fclose($output);
  return $csvContent;
}

function genericEntityList($tenantId, $table, $outputFormat = "html") {
  Global $conn;
  $headerData = schemaArrayFromSchema($table, $pk);
  $additionalValueQueryString = "";
  foreach($_REQUEST as $key=>$value){ //slurp up values passed in
    if(endsWith($key, "_id")){
      $additionalValueQueryString .= "&" . $key . "=" . urlencode($value);
    }
  }
  $thisDataSql = "SELECT * FROM " . $table;
  if($table != "tenant"  && $table != "user") {
    $thisDataSql .= " WHERE tenant_id=" . intval($tenantId);
  }
  $deviceId = gvfw("device_id");
  if($deviceId && $table== "device_feature" ){
    $thisDataSql .= " AND device_id=" . intval($deviceId);
  }
  $thisDataResult = mysqli_query($conn, $thisDataSql);
  $out = "<div class='listtools'><div class='basicbutton'><a href='?table=" . $table . "&action=startcreate" . $additionalValueQueryString . "'>Create</a></div> a new " . $table . "<//div>\n";
  if($thisDataResult) {
    $thisDataRows = mysqli_fetch_all($thisDataResult, MYSQLI_ASSOC); 
    $toolsTemplate = "<a href='?table=" . $table . "&" . $table . "_id=<" . $table . "_id/>'>Edit Info</a>";
    $toolsTemplate .= " | " . deleteLink($table, $table. "_id" ); 
    if(strtolower($outputFormat) == "csv") {
      $content = generateCsvContent($thisDataRows);
      download($path, $friendlyName, $content = "");
      die();
    } else {
      $out .= genericTable($thisDataRows, $headerData, $toolsTemplate, null, $table, $pk[0]);
    }
  }
  return $out;
}

function populateDictionaryFromSource($keys, $source, $user) {
  $out = [];
  //var_dump($source);
  foreach($keys as $key) {
    //var_dump($key);
    if($key == "tenant_id" && $user) {
      $out[$key] = $user["tenant_id"];
    } else {
      $out[$key] = gvfa($key, $source);
    }
    //echo "<HR>";
    //echo $source["device_id"];
    //var_dump($out);
  }
  return $out;
}

function pkSpecToWhereClause($pkSpec) {
  $out = "";
  foreach($pkSpec as $key=>$value) {
    if($value !== "") {
      $out .= $key . "=" . urlencode($value) . " AND ";
    }
  }
  $out = substr($out, 0, -4);
  //die($out);
  return $out;
}

function genericEntityForm($tenantId, $table, $errors){
  Global $conn;
  $schema = schemaArrayFromSchema($table, $pk);
  if($errors) {
    setValuesInSchema($_POST, $schema);
    setErrorsInSchema($errors, $schema);
  }
  $whereClause = "";
  foreach($pk as $thisPk) {
    $pkValue =  gvfa($thisPk, $_GET);
    if($thisPk == "tenant_id") {
      $pkValue = $tenantId;
    }
    $whereClause .= $thisPk . " = '" . $pkValue . "' AND ";

  }
  $whereClause = substr($whereClause, 0, -4);
  $thisDataSql = "SELECT * FROM " . $table . " WHERE " . $whereClause;
  //echo $table;
  //var_dump($data);
  if($table != "user"  && $table != "tenant") {
    $thisDataSql .= " AND tenant_id=" . intval($tenantId);
  }
  //echo $thisDataSql;
  $forceUpdate = false;
  $thisDataResult = mysqli_query($conn, $thisDataSql);
  if($thisDataResult) {
    $thisDataRows = mysqli_fetch_all($thisDataResult, MYSQLI_ASSOC);
    if($thisDataRows && count($thisDataRows) > 0) {
      $schema = setValuesInSchema($thisDataRows[0], $schema);
      $forceUpdate = true;
    }
  }
  //genericForm($data, $submitLabel, $waitingMesasage = "Saving...", $user = null, $onload = "") { //$data also includes any errors
  return genericForm($schema, "Save " . $table, "Saving...", "", $forceUpdate);
}

function setPropertyInSchema($data, &$schema, $property){
  foreach($data as $key=>$value) {
    $index = findRecordIndexByKey($schema, "name",  $key);
    if ($index !== null) {
        $schema[$index][$property] = $value;   // <-- update the real item
    }
  }
  return $schema;
}

function setValuesInSchema($data, &$schema){
  return setPropertyInSchema($data, $schema, "value");
}

function setErrorsInSchema($data, &$schema){
  return setPropertyInSchema($data, $schema, "error");
}
 
function genericEntitySave($table, $forceUpdate = false) {
  global $conn, $user;
  global $encryptionPassword;
 
  $filename = "";
  $tenantId = $user["tenant_id"];
  $tablesThatRequireUser = tablesThatRequireUser();
 
  $tableSpec = schemaArrayFromSchema($table, $pk);
  $data = $_POST;
  //var_dump($_POST);
  if(array_key_exists("password", $data) &&  (array_key_exists("_new_password", $data) &&  gvfa("_new_password", $data) == true)){
    $data["password"] =  crypt($data["password"], $encryptionPassword);
  }
  if(in_array($table, $tablesThatRequireUser)){
    $data["user_id"] = $user["user_id"];
  }
 
  //need data from the $_FILES collection for their database fields, mostly just to know the extension but also the original file name
  if($_FILES) {
    foreach($_FILES as $datum => $value) {
      if(array_key_exists($datum, $_FILES)) {
        $tempFile = $_FILES[$datum]["tmp_name"];
        if($tempFile) {
          $data[$datum] = $_FILES[$datum]["name"];
          //$data["thumbnail"] = $filename; //must revisit!!!
        }
      }
    }
  }
  if($table != "tenant") {
    $pkSpec = populateDictionaryFromSource($pk, $_REQUEST, $user); //this used to work from $_POST but no longer does
  } else {
    if(canUserDoThing($user, "super")) {
      $pkSpec = populateDictionaryFromSource($pk, $_REQUEST, $_REQUEST); //make sure our user is a superuser!
    } else {
      return array($pk[0]=>"insufficient permissions", "_sql"=>"");
    }
  }
  //var_dump($pkSpec);
  $savedPk = implode("-", array_values($pkSpec));
  unset($data['action']);
  //var_dump($tableSpec);
  foreach($pk as $thisPk) {
    $pkRecord = findRecordByKey($tableSpec, "name",  $thisPk);
    
    //var_dump($pkRecord);
    if(gvfa("extra", $pkRecord) == "auto_increment"  || $forceUpdate) {
      //echo "<br>^<br>";
      unset($data[$thisPk]);
    } else {
      //echo "<br>*<br>";
      unset($pkSpec[$thisPk]);
    }
  }
  //var_dump($data);
  //var_dump($pkSpec);
  //die();
  unset($data['created']);
  if($table != "user"  && $table != "tenant") {
    $data["tenant_id"] = $tenantId;
  } else {
    //unset($data["tenant_id"]);
  }
  //die(var_dump($pkSpec));
  $sql = insertUpdateSql($conn, $table, $pkSpec, $data);
  //die($sql);
  if (mysqli_multi_query($conn, $sql)) {
    do {
      // Store first result set
      if ($result = mysqli_store_result($conn)) {
        while ($row = mysqli_fetch_row($result)) {
          printf("%s\n", $row[0]);
        }
        mysqli_free_result($result);
        $error = mysqli_error($conn);
				if($error != ""){
          //die($sql);
          //die($error);
          return array($pk[0]=>$error, "_sql"=>$sql);
          echo $sql;
          echo "\n<hr/>\n";
					die($error);
				}
				
      }
      // if there are more result-sets, the print a divider
      if (mysqli_more_results($conn)) {
        printf("-------------\n");
      }
       //Prepare next result set
    } while (mysqli_next_result($conn));
  } else {
      $error = mysqli_error($conn);
      //die($error);
      if($error != ""){
        return array($pk[0]=>$error, "_sql"=>$sql);
        echo $sql;
        echo "\n<hr/>\n";
        die($error);
      }
  }

  //die($sql);
  $id = mysqli_insert_id($conn);
  $url = "?table=" . $table;
  $deviceId = gvfw("device_id");
  if($deviceId && $table != "device"){
    $url .=  "&device_id=" . $deviceId;
  }
  
  //die($tempFile . "===<BR>" );
  //copy any uploaded files to their proper home
  if($_FILES) {
    foreach($_FILES as $datum => $value) {
      $extension = pathinfo($_FILES[$datum]["name"], PATHINFO_EXTENSION);
      //die($id . "*" . $savedPk);
      if(!$id && $savedPk) {
        $id = $savedPk;
        
        $assetFilePath  = buildUploadPath($table, $id, $datum, $extension);
        //die($tempFile . "*" . $assetFilePath);
        copy($tempFile, $assetFilePath);
      }
 
    }
  }
  /*
  echo "<P>";
  echo $error;
  die();
  */
  header("Location: " . $url);
}

function extractErrorColumnName($errorString) {
    $matches = [];
    // Look for a backtick-wrapped word followed by " at row"
    if (preg_match('/`([^`]+)`\s+at\s+row/i', $errorString, $matches)) {
        return $matches[1];
    }
    return null; // nothing found
}

function setFormDataErrorByName(array &$data, $name, $error) {
    foreach ($data as &$record) {
        if (isset($record['name']) && $record['name'] === $name) {
            $record['error'] = $error; // create or overwrite
            return true; // found and updated
        }
    }
    return false; // no matching record found
}

function genericFormItem($datum, $columnCount, &$onSubmitManyToManyItems, &$guessAtTable, &$guessAtPk, &$textareaIds, $user, &$data, $formItemNamePrefix = "") {
    global $conn;
    $out = "";
    $label = gvfa("label", $datum);
    $frontendValidation = gvfa("frontend_validation", $datum);
    $validationString = "";
    if($frontendValidation){
      $validationString = ' onblur="' . $frontendValidation . '"';
    }
		$value = str_replace("\\\\", "\\", gvfa("value", $datum)); 
    //var_dump($datum);
		$name = gvfa("name", $datum); 
    $changeFunction = gvfa("change-function", $datum); 
		$type = strtolower(gvfa("type", $datum)); 
		$range = strtolower(gvfa("range", $datum)); 
    $accentColor = gvfa("accent_color", $datum, "#66eeee");
    $helpText = gvfa("help_text", $datum);
    //echo $name .  " " . $accentColor . "<BR>";
    $width = 200;
 
    if($formItemNamePrefix == ""  && endsWith($name, "_id") && $columnCount == 0  && ($type == "" || $type == "number" || $type == "int" || $type == "read_only")) { //make first column read-only if it's an _id, but not if it's in a json-produced sub-editor
    //if($type == "read_only") {
      //var_dump($datum);
      //echo "<HR>";
      $extra = gvfa("extra", $datum);
      //var_dump($extra);
      if(gvfa("autogenerated", $datum) && strpos($extra, "auto_increment") !== false || !gvfa("autogenerated", $datum)) {
        $type = "read_only";
      }
      $guessAtTable = str_replace("_id", "", $name);
      $guessAtPk = $value;
    }
 
    if(gvfa("width", $datum)){
      $width = gvfa("width", $datum);
    }
    $height = '';
    if(gvfa("height", $datum)){
      $height = gvfa("height", $datum);
    }
    $noSyntaxHighlighting = false;
    $noSyntaxHighlighting =gvfa("no_syntax_highlighting", $datum); 
    $values =gvfa("values", $datum); 
		$error = gvfa("error", $datum); 
    //this code automatically displays SQL errors on the form at the input that caused the error.
    //it does this using an error parser at extractErrorColumnName and then moves the actual error to the right
    //place in the $data array
    if($error  && strpos($error, " at row ") !== false) {  
      $columnForError = extractErrorColumnName($error);
      //echo "*" . $columnForError . "*" . $error . "<br>";
      setFormDataErrorByName($data, $columnForError, $error);
      if($columnForError != $name) {
        $error = "";
      }
      
    }
		if($label == "") {
			$label = $name;
		}
		if($type == "") {
			$type = "text";
		}
    $idString = "";
		if($type == "file") {
			$idString = "id='file'";
      $waitingMesasage = "Uploading..."; //doesn't actually make it out of here but whatevs
		}
		if($type == "hidden") {
      $out .= "<input name='" . $formItemNamePrefix  . $name . "' value=\"" .  ($value) . "\" type='" . $type . "'/>";
		} else {
      $helpLink = "";
      if($helpText){
        $helpLink =  '<div class="help-wrap"><button  class="help-button" type="button" aria-label="Help" aria-expanded="false"  >?</button>';
        $helpLink .= '<div class="help-popup"  role="tooltip" aria-hidden="true">'. $helpText . '</div></div>';
      }
      $out .= "\n\t<div class='genericformelementlabel'>" . $helpLink  . $label . ": \n\t</div>";
      $out .= "\n\t<div class='genericformelementinput'>";
      $out .= "\n\t\t<div class='genericformerror'>" . $error . "\n\t\t</div>";
      $template = gvfa("template", $datum);
      //echo $name . "<BR>";
      //var_dump($template);
      //echo "<P>";
      if($type == 'array') { //if perfectly recursive
        $template = json_encode([$template]);
        //echo "!:" . $name . "<BR>";
        //var_dump($template);
        $out .= generateSubFormFromJson($name, json_encode($value), $template, $formItemNamePrefix );
      } else if($type == 'json') {
        if($value) {
          $out .= generateSubFormFromJson($name, $value, $template, $formItemNamePrefix );
        } else {
          
          $out .= generateSubFormFromJson($name, $template, $template, $formItemNamePrefix );

        }
      } else if($type == 'multiselect') {
        foreach($values as $specificValue){
          $checkPart = "";
          if(is_array($value)) {
            foreach($value as $selectedValue){
              if($selectedValue == $specificValue){
                $checkPart  = " checked='checked'";
              }
            }

          }
          $out .= "\n\t\t<input style='accent-color:" .  $accentColor . "' type='checkbox' name='" . $formItemNamePrefix  . $name . "[]' value='" . $specificValue . " " . $checkPart . "'/> " . $specificValue . "<br/>";
        }
      } else if($type == 'select') {
        //echo $values;
        if($range  && strpos($range, "...") !== false) {
          $rangeParts = explode("...", $range);
          $bottomRangePart = $rangeParts[0];
          $topRangePart = $rangeParts[1];
          $increment = 1;
          if(count($rangeParts) > 2) {
            $increment = intval($rangeParts[2]);
          }
          $values = [];
          for($rangeCounter = intval($bottomRangePart); $rangeCounter <= $topRangePart; $rangeCounter =  $rangeCounter + $increment) {
            $values[] = $rangeCounter;
          }
        }
        $onChangePart = "";
        if($changeFunction) {
          $onChangePart = " onchange=\"" . $changeFunction . "\" ";
        }
        $out .= "\n\t\t<select " . str_replace("onblur=", "onchange=", $validationString) . " " . $onChangePart. " name='" . $formItemNamePrefix  . $name . "' />";
        if(is_string($values)) {
          $out .= "\n\t\t\t<option value='0'>none</option>";
          //var_dump($user);
          if($user) {
            $values = tokenReplace($values, $user); //I'd has something embarrassingly hardcoded here until I had $user available
          }
 
          $result = mysqli_query($conn, $values); //REALLY NEED TO SANITIZE $values since it contains RAW SQL!!!
          
   
          if($result){
            $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
  
            if($rows){
              foreach($rows as $row){
                $selected = "";
                if(!$value){
                  $value = gvfw($name);
                }
                if($row[$name] === $value) {
                  $selected = " selected='selected' ";

                }
                $out .= "\n\t\t\t<option " . $selected . " value='". $row[$name] . "'>" . $row["text"]  . "</option/>";

              }
          }
        }
          

        } else if(is_array($values)){
          $out .= "\n\t\t\t<option value=''>none</option>";
          foreach($values as &$optionValue) {
            $selected = "";
            if($value == $optionValue  && $optionValue != ""){
              $selected = "selected";

            }
            $out .= "\n\t\t\t<option ". $selected . ">" . $optionValue . "</option/>";
          }
        }
        $out .= "\n\t\t</select>";
      } else if ($type == "many-to-many") {
        //echo $values;
        $result = mysqli_query($conn, $values); //REALLY NEED TO SANITIZE $values since it contains RAW SQL!!!
        $rows = null;
        $itemTool = gvfa("item_tool", $datum);
        //might want to do this at some point:
        //$itemTool =  tokenReplace($itemTool, $row, $guessAtTable) . ";"; 
        
        $itemToolString = "";
        if($itemTool){
          $itemToolString = " onmouseup='" . $itemTool . "' ";
        }
        if($result) {
          $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
        }
        $out .= "\n\t\t<div class='destinationitems'>";
        $out .= "attached:<br/>";
        if($height == ""){
          $height = 5;
        }
        $out .= "\n\t\t<select " . str_replace("onblur=", "onchange=", $validationString) . " style='accent-color:" .  $accentColor . "'  multiple='multiple' name='" . $formItemNamePrefix  . $name . "[]' id='dest_" . $formItemNamePrefix  . $name . "' size='" . intval($height) . "'>";
        if($rows) {
          foreach($rows as $row){
            $selected = "";
            if(!$value){
              $value = gvfw($name);
            }
            if($row[$name] == $value) {
              $selected = " selected='selected' ";

            }

            if($row["has"] ){
              $out .= "\n\t\t\t<option " . $itemToolString . $selected . " value='". $row[$name] . "'>" . $row["text"]  . "</option>";
            }

          }
        }
        $out .= "\n\t\t</select>";
        $onSubmitManyToManyItems[] = $formItemNamePrefix  . $name;
        //var_dump($onSubmitManyToManyItems);
        $out .= "</div>\n"; 
        $out .= "<div class='manytomanytools'>\n";
        $out .= "<input id='havechangedmanytomany' name='_have_changed_many_to_many' value=0 type='hidden' />";
        $out .= "<input id='_dest_" . $formItemNamePrefix  . $name ."_old_many_to_many' name='_dest" . $formItemNamePrefix  .$name ."_old_many_to_many' value='' type='hidden' />";
        $out .= "<button onclick='return copyManyToMany(\"source_" . $formItemNamePrefix  . $name ."\", \"dest_" . $formItemNamePrefix  .$name ."\")'>&lt;</button>";
        $out .= "<button onclick='return copyManyToMany(\"dest_" . $formItemNamePrefix  . $name ."\", \"source_" . $formItemNamePrefix  .$name ."\")'>&gt;</button>";
        $out .= "\n\t</div>"; 
        $out .= "\n\t<div class='sourceitems'>";
        $out .= "available:<br/>";
        $out .= "<select " . str_replace("onblur=", "onchange=", $validationString)  . " style='accent-color:" . $accentColor . "' name='source_" . $formItemNamePrefix  .$name . "' id='source_" . $formItemNamePrefix  .$name . "' size='" . intval($height) . "'/>";
        if($rows) {
          foreach($rows as $row){
            $selected = "";
            if(!$value){
              $value = gvfw($name);
            }
            if($row[$name] == $value) {
              $selected = " selected='selected' ";

            }
            if(!$row["has"] ){
              $out .= "\n\t\t\t<option " . $itemToolString . $selected . " value='". $row[$name] . "'>" . $row["text"]  . "</option/>";
            }

          }
        }
        $out .= "\n\t\t</select>";
        $out .= "\n\t</div>"; 
        $out .= "<div class='toolpanel' id='panel_" . $formItemNamePrefix  . $name . "'>\n"; 
        $out .= "\n\t</div>"; 

      } else if ($type == "bool" || $type == "checkbox"){
        $checked = "";
          if($value) {

            $checked = "checked";
          }
        $out .= "\n\t\t<input style='accent-color:" .  $accentColor . "' value='1' name='" . $formItemNamePrefix  .$name . "'  " . $checked . " type='checkbox'/>\n";
      } else if ($type == "read_only"){
        $out .= $value . "\n";
      } else {
        if($height){
          $textAreaId = "id-" . $formItemNamePrefix  . $name;
          $idString = "id='" . $textAreaId  . "'";
          if(!$noSyntaxHighlighting) {
            array_push($textareaIds, $textAreaId);
          }
          $codeLanguage = gvfa("code_language", $datum, "html");
          $out .= "\n\t\t<textarea " . $validationString . " " .  $idString . " style='width:" . $width . "px;height:" . $height . "px;accent-color:" . $accentColor . "' name='" .  $formItemNamePrefix  . $name . "'  />" .  $value  . "</textarea>\n";
        } else {
          $specialNumberAttribs = "";
          if ($type == "number") {
            $specialNumberAttribs = " step='0.0000000000001' ";
          }
          if ($type == "int") {
            $type == "number";
            $specialNumberAttribs = " step='1' ";
          }
          $inputJavascript = "";
          if($type == "plaintext_password") {
            $inputJavascript = "onchange=\"document.getElementById('_new_password').checked=true\"";
          }
          $out .= "\n\t\t<input " . $inputJavascript  . " " . $validationString . " style='width:" . $width . "px;accent-color:" . $accentColor . "' " . $idString. " " . $specialNumberAttribs . "  name='" . $formItemNamePrefix  . $name . "' value=\"" .  $value . "\" type='" . $type . "'/>\n";
          if($type == "file") {
            $out .= $value;
            $extension = pathinfo($value, PATHINFO_EXTENSION);
            //if only we knew $table and pkValue, we could display a thumbnail.  we can kinda figure it out in most cases
            $possibleImagePath = "./" . buildUploadPath($guessAtTable, $guessAtPk, $formItemNamePrefix  .$name, $extension);
            //echo $possibleImagePath;
            if(file_exists($possibleImagePath) && isImage($possibleImagePath)) {
              $out .= "<a href='" .$possibleImagePath  . "' target='_new'><img style='width:100px;padding-left:10px;' src='" . $possibleImagePath  . "'/></a>\n";
            }
          }
          if($type == "plaintext_password") {
            $out .= "\n\t\t<input id='_new_password' name='_new_password' value='1' type='checkbox'>\n password not yet encrypted";
          }
        }
      }
        
      $out .= "\n\t</div>";
  }
  
  return $out;
}

function genericForm($data, $submitLabel, $waitingMesasage = "Saving...", $onload = "", $forceUpdate = false) { //$data also includes any errors
  global $conn, $user;
  //var_dump($data);
  $textareaIds = [];
	$out = "";
  $noWaiting = false;
  $onSubmitManyToManyItems = [];
  $out .= "<script>\n";
  $out .= "let formSpec = " . json_encode($data) . ";";
  $out .= "</script>\n";
	$out .= "<div class='genericform'>\n";
  $columnCount = 0;
  if(!$data){
    return;
  }
  $guessAtTable = "";
  $guessAtPk = "";
	foreach($data as &$datum) {
    $out .= genericFormItem($datum, $columnCount, $onSubmitManyToManyItems,$guessAtTable, $guessAtPk, $textareaIds, $user, $data, "");
    $columnCount++;
	}
	$out .= "<div class='genericformelementlabel'><input name='action' id='action' value='" .  $submitLabel. "' type='submit'/></div>\n";
  $out .= "<input  name='_data' value=\"" . htmlspecialchars(json_encode($data)) . "\" type='hidden'/>";
  $out .= "<input type='hidden' name='_forceupdate' value='" . $forceUpdate . "'/>\n";
	$out .= "</div>\n";
	$out .= "</form>\n";
  $out .= "\n<script>let onSubmitManyToManyItems=['" . implode("','", $onSubmitManyToManyItems) . "'];</script>\n";
  $onSubmit = "onsubmit='formSubmitTasks();startWaiting(\"" . $waitingMesasage . "\")'";
  //prepend the <form> tag
  $out = "<form name='genericForm' " . $onSubmit . " method='post' name='genericform' id='genericform' enctype='multipart/form-data'>\n" . $out;
  if(count($textareaIds) > 0){
    $out .= "<script src=\"./tinymce/tinymce.min.js\" referrerpolicy=\"origin\"></script>\n";
    $out .= "<link rel=\"stylesheet\" href=\"https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.5/codemirror.min.css\">\n";
    $out .= "<script src=\"https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.5/codemirror.min.js\"></script>\n";
    $out .= "<script src=\"https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.5/mode/sql/sql.min.js\"></script>\n";
    $out .= "<script src=\"https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.5/mode/javascript/javascript.min.js\"></script>\n";
    $out .= "\n<script>\n";
    $out.= "let textAreaCount = 0;\n";
    $out.= "let textareaIds = ['" . implode("','", $textareaIds) . "'];\n";
    $out .= "\ntextareaIds.forEach(id => {\n";
    $out .= "let textArea = document.getElementById(id);\n";
    $out .= "let textAreaName = textArea.name;\n";
    $out .= "let formItemInfoRecord = findObjectByName(formSpec, textAreaName);\n";
    $out .= "let codeLanguage = formItemInfoRecord[\"code_language\"];\n";
    $out .= "formattedCode = textArea.value;\n";
    $out .= "mode = 'text/x-html';";
    $out .= "if (codeLanguage == 'sql'){;\n";
    $out .= " formattedCode = formatSQL(textArea.value);\n";
    $out .= " mode = 'text/x-' + codeLanguage;\n";
    $out .= "}\n;";
    $out .= "if (codeLanguage == 'json'){;\n";
    $out .= " formattedCode = formatJSON(textArea.value);\n";
    $out .= " mode = 'application/' + codeLanguage;\n";
    $out .= "}\n;";
    $out .= "textArea.value = formattedCode;\n";
    $out .= "let editor = CodeMirror.fromTextArea(textArea, {\n";
    $out .=  "lineNumbers: true,\n";
    $out .= " mode:     mode,\n";
    $out .= " theme: \"default\",\n";
    $out .= "tabSize: 2,\n";
    $out .= "indentWithTabs: true,\n";
    $out .= "smartIndent: true,\n";
    $out .= "autoCloseBrackets: true,\n";
    $out .= "lineWrapping: true\n";
    $out .= "});\n";
    $out .= "editor.setSize(formItemInfoRecord['width'] + 'px', formItemInfoRecord['height'] + 'px');\n";

    $out .= "editor.on('blur', (cm) => {
          console.log('Editor lost focus');
          // Handle your blur event here
          
          console.log(formItemInfoRecord);
          editor.save(); 
          eval(formItemInfoRecord[\"frontend_validation\"]);
          //console.log('CodeMirror content:', value);
      });\n";



    $out.= "textAreaCount++;\n";
    $out .= "});\n";
    $out .= "\n</script>\n";
  }
  if($onload){
    $out .= "\n<script>" . $onload . "</script>\n";
  }
	return $out;
}

function assembledJsonData($template, $parentName, $sourceData, $prefix = ""){
  //var_dump($template);
  //echo gettype($sourceData);
  //echo $sourceData["config|excludeNumbers"] . "^";
  $dataArray  = [];
  if(!array_is_list($template)) { //this means our template is very simple
    $datum = [];
    foreach ($template as $key=>$value) {
      $datum["name"] = $key;
      $datum["value"] = $value;
      $dataArray[] = $datum;
    }
  } else {
    $dataArray = $template;
  }
  $out = [];
  foreach($dataArray  as $item){
    $key = gvfa("name", $item);
    $value = gvfa("value", $item);
    $subTemplate = gvfa("template", $item);
    $arrayDataBeingFound = true;
    $arrayedDataIndex = 0;
    //echo $key . "<-<BR>";
    while($arrayDataBeingFound){
      
      if (is_array($value)) {
        $out[$key] = assembledJsonData($template[$key], $key, $sourceData, $prefix . $parentName . "|" .  $key);
      } else if ($subTemplate) {
        //var_dump($template);
        //echo "<BR>". $key . "XXXXX<BR>";
        $foundData = assembledJsonData([$subTemplate], $key, $sourceData,  $prefix . $parentName . "|" . strval($arrayedDataIndex) . "|");
        if($foundData ){
          if(!is_null($foundData)) {
            var_dump($foundData);
            echo "<BR>";
            $out[$key][$arrayedDataIndex] = $foundData;
          }
        } else {
      
            //return $out;
            $arrayDataBeingFound = false;
          
        }
        if($arrayedDataIndex > 10){
          //temporary hack!
          //$arrayDataBeingFound = false;
        }
      } else {
        $keyToTry = $prefix .  $parentName . "|" .  $key;
        //var_dump($_POST);
        //echo "\n<BR>\n";
        //die($keyToTry );
        if(array_key_exists($keyToTry, $sourceData)){
            $valueToTry = $sourceData[$keyToTry];
            if($valueToTry) {
              $out[$key] = $sourceData[$keyToTry];
            }
        }
        $arrayDataBeingFound = false;
      }
      if($arrayedDataIndex > 10){
        //temporary hack!
        //$arrayDataBeingFound = false;
      }
      /*
      $proposedArrayKey = $parentName . "|"  . strval($arrayedDataIndex) .  "|" . $key;
      if(array_key_exists($proposedArrayKey, $sourceData)) {
        if($sourceData[$proposedArrayKey]) {
          $out[$key][$arrayedDataIndex] = $sourceData[$proposedArrayKey];
        }
      } else {
        $arrayDataBeingFound = false;
      }
      */
      $arrayedDataIndex++;
    }
    $keyToTry = $parentName . "|" .  $key;
    //echo $keyToTry . "\n<BR>\n";
    //var_dump($_REQUEST);
    if(array_key_exists($keyToTry, $sourceData)) {
      $out[$key] = $sourceData[$keyToTry];
    }
  }
  //echo $parentName ;
  if( $prefix == "") {
    //var_dump($_REQUEST);
    //echo "\n<HR>\n";
    //var_dump($out);
    //die();
  }
  return $out;
}

function reassembleFormJson($formData, $sourceData){
  //echo gettype($sourceData);
  foreach($formData as &$datum) {
    $datum = (array)$datum;
    $label = gvfa("label", $datum);
		$value = str_replace("\\\\", "\\", gvfa("value", $datum)); 
		$name = gvfa("name", $datum); 
		$type = strtolower(gvfa("type", $datum)); 
    $values =gvfa("values", $datum); 
		$error = gvfa("error", $datum); 
    if($type == "json"){
      if($datum["template"]) {
        $out = json_encode(assembledJsonData(json_decode($datum["template"], true), $name,  $sourceData, ""));

        return $out;
        //foreach($formData["template"]  as $key => $value){

        
      }
    }
  }
  die();
}



function getUserById($id) {
  Global $conn;
  $sql = "SELECT * FROM `user` WHERE user_id = " . intval($id);
  $result = mysqli_query($conn, $sql);
  $row = $result->fetch_assoc();
  return $row;
}

//needs to be made so users and tenants can be many to many
//also returns tenant information
function getUser($email, $tenantId = null) {
  Global $conn;
  $user = null;
  $sql = "SELECT * FROM `user` WHERE email = '" . mysqli_real_escape_string($conn, $email) . "'";
  $result = mysqli_query($conn, $sql);
  if($result){
    $user = $result->fetch_assoc();
    $role = $user["role"];
    $sql = "SELECT * FROM `tenant_user` tu JOIN tenant t ON tu.tenant_id=t.tenant_id WHERE user_id = '" . $user["user_id"] . "'";
    if($tenantId){
      $sql .= " AND t.tenant_id = " . intval($tenantId);
    }
    //echo $sql;
    $result = mysqli_query($conn, $sql);
    $user["tenants"] = null;
    if($result){
      $tenants = mysqli_fetch_all($result, MYSQLI_ASSOC);
      //var_dump($tenants);
      if(count($tenants) > 0) {
        $tenant = $tenants[0];
        $tenant["role"] = $role;//a temporary hack that will probably be good for awhile -- overwrite the mapping table role with the user role;
        $user["tenants"] = $tenants;
        $user  = smartArrayMerge($tenant, $user);
      }
    }
  }
  //var_dump($user);
  return $user;
}

//merge the parts of two arrays, prioritizing the higherPriority values unless those values are empty
function smartArrayMerge($lowerPriority, $higherPriority){
    $result = $lowerPriority;
    foreach ($higherPriority as $key => $value) {
        if ($value !== null && $value !== '') {
            $result[$key] = $value;
        } elseif (!array_key_exists($key, $result)) {
            $result[$key] = $value;
        }
    }
    return $result;
}

function impersonateUser($impersonatedUserId) {
  Global $poserCookieName;
  setcookie($poserCookieName, siteEncrypt($impersonatedUserId), time() + (30 * 365 * 24 * 60 * 60));
  header("location: .");
}

function getImpersonator($justId = true){
  Global $poserCookieName;
  $poserId = siteDecrypt(gvfa($poserCookieName, $_COOKIE));
  //die($poserCookieName . " " . $poserId );
  if($justId){
    return $poserId;
  }
  return getUserById($poserId);
}

function setTenant($encryptedTenantId){
  Global $tenantCookieName;
  setcookie($tenantCookieName, $encryptedTenantId, time() + (30 * 365 * 24 * 60 * 60));
  header('Location: '.$_SERVER['PHP_SELF']);
}

function availableRoles(){
  return ["", "viewer", "operator", "subadmin", "admin", "super"];
}

function loginUser($source = NULL, $tenant_id = NULL) {
  Global $conn;
  Global $encryptionPassword;
  Global $cookiename;
  Global $tenantCookieName;
  if($source == NULL) {
  	$source = $_REQUEST;
  }
  $email = gvfa("email", $source);
  $passwordIn = gvfa("password", $source);
  $sql = "SELECT `email`, `password`, t.tenant_id, name as tenant_name, about FROM `user` u JOIN tenant_user tu ON u.user_id=tu.user_id JOIN tenant t ON tu.tenant_id = t.tenant_id WHERE email = '" . mysqli_real_escape_string($conn, $email) . "' AND (u.expired IS NULL OR u.expired>NOW()) AND (t.expired IS NULL OR t.expired>NOW()) ";

  if($tenant_id){
    $sql .= " AND t.tenant_id = " . $tenant_id;
  }
  //die($sql);
  $result = mysqli_query($conn, $sql);
  if(!$result){
    header("location: .");
    die();

  }
  //try{
    $row  = NULL;
    $iv = "0x12345678123456";
    $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
    //var_dump( $rows);
    if(count($rows) > 1) {
      $out ="<div class='tenantpicker'>\n";
      $out .="<div class='listtitle'>Pick a Tenant</div>\n";
      $row = $rows[0];
      $email = $row["email"];
      $passwordHashed = $row["password"];
      if (password_verify($passwordIn, $passwordHashed)) {
        //die("we are setting a cookie");
        setcookie($cookiename, siteEncrypt($email), time() + (30 * 365 * 24 * 60 * 60));
        foreach($rows as &$row) {
          $out .="<div><a href='?action=settenant&encrypted_tenant_id=" . urlencode(siteEncrypt($row["tenant_id"])). "'>" .$row["tenant_name"] . "</a> <div class='description'>" . $row["about"]  . "</div></div>";

        }
        //echo $out;
        return $out;
      }
      $out .="</div>\n";
    } else if($rows && count($rows) > 0) {
      $row = $rows[0];
    }
    if($row  && $row["email"] && $row["password"]) {
      //$tenant_id = $row["tenant_id"];
      $email = $row["email"];
      $passwordHashed = $row["password"];
      //die($passwordHashed . "*" . $passwordIn);
      //for debugging:
      //echo crypt($passwordIn, $encryptionPassword);
      //die(crypt("public", $encryptionPassword) . "*" . $passwordIn . "*" . crypt($passwordIn, $encryptionPassword) . "*" . $passwordHashed . "*" .password_verify($passwordIn, $passwordHashed) . "*");
      if (password_verify($passwordIn, $passwordHashed)) {
          setcookie($cookiename, siteEncrypt($email), time() + (30 * 365 * 24 * 60 * 60));
          setcookie($tenantCookieName, siteEncrypt($tenant_id), time() + (30 * 365 * 24 * 60 * 60));
          header('Location: '.$_SERVER['PHP_SELF']);
          //echo "LOGGED IN!!!" . $email ;
          die;
      }
    }
    return false;

  //}  catch(Exception $e) {
    //header("location: .");
  //}
}

function siteEncrypt($text){
  Global $encryptionPassword;
  $ivLength  = openssl_cipher_iv_length('AES-128-CTR');
  $iv = openssl_random_pseudo_bytes($ivLength);
  $out = base64_encode($iv . openssl_encrypt($text , "AES-128-CTR", $encryptionPassword, 0, $iv));
  return $out;
}

function siteDecrypt($encrytedText){
  Global $encryptionPassword;
  $ivLength = openssl_cipher_iv_length('AES-128-CTR');
  $data = base64_decode($encrytedText);
  
  $iv = substr($data, 0, $ivLength);
  $encrypted = substr($data, $ivLength);
  //echo $encrytedText . "|" . $iv . "|" . $encrypted ;
  // Decrypt the data
  return openssl_decrypt($encrypted, 'AES-128-CTR', $encryptionPassword, 0, $iv);
}

function topmostNav() {
	$tabData = array(

    [
      'label' => 'Weather',
      'url'=> "index.php",
      'lpad'=> 22
    ],
    [
      'label' => 'Energy',
      'url' => "energy.php"
    ],
    [
      'label' => 'Maps',
      'url' => "map.php"
    ],
    [
      'label' => 'Messages',
      'url' => "message.php"
    ],
    [
      'label' => 'Device Control',
      'url' => "tool.php"
    ]
    );
  $out = "\n<div class='nav'>\n";
  $currentMode = gvfa('table', $_REQUEST);
  $deviceId = gvfa('device_id', $_REQUEST);
  foreach($tabData as &$tab) {
    $label = gvfa("label", $tab);
    $url = gvfa("url", $tab); 
    $lpad = gvfa("lpad", $tab); 
    $rpad = gvfa("rpad", $tab); 
    $class = "navtab";
    $pathArray = explode("/", $_SERVER['PHP_SELF']);
    $currentFile = $pathArray[count($pathArray) - 1];
    //echo $url . " " . $currentFile  . "<br/>";
    if($currentFile == $url) {
      $class = "navtabthere";
    }
    if($lpad) {
      $out .= "<span style='padding-right:" . $lpad . "px;width:10px;height:12px'></span>\n";
    }
    $out .= "\n<a href='./" . $url . "'><div class='" . $class . "'>" . $label . "</div></a>\n";
    if($rpad) {
      $out .= "<span style='padding-right:" . $rpad . "px;width:10px;height:12px'></span>\n";
    }
  }
  $out .= "</div>\n";
  return $out;

}

function tabNav($user) {
  $etcTables = array("configuration_option",  "sensor",  "device_type", "feature_type", "device_type_feature", "management_rule", "weather_condition", "ir_pulse_sequence","command","command_type","tenant", "user");
	$tabData = array(
 
  [
    'label' => 'Devices',
    'table' => 'device' 
  ],
  [
    'label' => 'Device Features',
    'table' => 'device_feature' 
  ],
  [
    'label' => 'Sensor Data',
    'table' => 'sensors' 
  ],
  [
    'label' => 'Reports',
    'table' => 'report' 
  ]
  
	);
  if($user && ($user["role"] == "super" || $user["role"] == "admin")){
    $tabData[] =   [
      'label' => 'Utilities',
      'table' => 'utilities' 
    ];
  }
  $tabData[] =
    [
      'label' => 'Etc',
      'table' => 'etc' 
    ];
	$out = "<div class='nav'>";
  $currentMode = gvfa('table', $_REQUEST);
  $deviceId = gvfa('device_id', $_REQUEST);
 
  foreach($tabData as &$tab) {

    if($currentMode == "") {
      $currentMode  = "device";
    } else if ($currentMode == "etc"){
      //$currentMode  = "device_type_feature";
    }
    $label = gvfa("label", $tab);
    $table = gvfa("table", $tab); 
    $class = "navtab";
    if($currentMode == $table || array_search($currentMode, $etcTables) !== false && $table == "etc") {
      $class = "navtabthere";
    }
    $url = "?table=" . $table;
    if($table!= "device"){
      $url .= "&device_id=" . $deviceId;
    }
    
    $out .= "\n<a href='" . $url . "'><div class='" . $class . "'>" . $label . "</div></a>\n";
  }
  $out .= "</div>\n";
  
  if($currentMode == "etc" || array_search($currentMode, $etcTables) !== false) {
    $out .="<br/>";
    $out .= etcTabNav($user);
  }
  return $out;
}


function etcTabNav($user) {
  $tabData = array(
 
    [
      'label' => 'Device Types',
      'table' => 'device_type' 
    ] ,
    [
      'label' => 'Feature Types',
      'table' => 'feature_type' 
    ] ,
    [
      'label' => 'Device Feature Types',
      'table' => 'device_type_feature' 
    ] 
    ,
    [
      'label' => 'Management Rules',
      'table' => 'management_rule' 
    ]
    ,
    [
      'label' => 'Weather Conditions',
      'table' => 'weather_condition' 
    ],
    [
      'label' => 'Device Options',
      'table' => 'configuration_option' 
    ],
    [
      'label' => 'Sensors',
      'table' => 'sensor' 
    ]
    );
    if($user && ($user["role"] == "super" || $user["role"] == "admin")){
      $tabData[] =   [
        'label' => 'IR Sequences',
        'table' => 'ir_pulse_sequence' 
      ];
      $tabData[] =   [
        'label' => 'Command',
        'table' => 'command' 
      ];
      $tabData[] =   [
        'label' => 'Command Type',
        'table' => 'command_type' 
      ];
      $tabData[] =   [
        'label' => 'Tenants',
        'table' => 'tenant' 
      ];
    }
    if($user && $user["role"] == "super") {
      $tabData[] =   [
        'label' => 'Users',
        'table' => 'user' 
      ];
  
    }
    $out = "<div class='nav'>";
    $currentMode = gvfa('table', $_REQUEST);
    $deviceId = gvfa('device_id', $_REQUEST);
   
    foreach($tabData as &$tab) {
  
      if($currentMode == "") {
        $currentMode  = "device";
      }
      $label = gvfa("label", $tab);
      $table = gvfa("table", $tab); 
      $class = "navtab";
      if($currentMode == $table || $table=="device_type_feature" && $currentMode == "etc") {
        $class = "navtabthere";
      }
      $url = "?table=" . $table;
      if($table!= "word_list"){
        //$url .= "&word_list_id=" . $wordListId ; //too messy
      }
      if($table!= "device"){
        $url .= "&device_id=" . $deviceId;
      }
      
      $out .= "\n<a href='" . $url . "'><div class='" . $class . "'>" . $label . "</div></a>\n";
    }
    $out .= "</div>\n";
    return $out;

}


function genericTable($rows, $headerData = NULL, $toolsTemplate = NULL, $sql = null, $tableName = "", $primaryKeyName = "", $doNotRefresh = true, $tableTools = '') { //aka genericList
  global $encryptionPassword, $user;
  if($headerData == NULL  && $rows  && $rows[0]) {
    $headerData = [];
    foreach(array_keys($rows[0]) as &$key) {
      array_push($headerData, array("label"=>$key, "name"=>$key));
    }
  }
  if(!$headerData){
    $headerData = [];
  }
  $tableId = "list-" . $tableName;
  $out = "";
  $searchCondition = "";
  $otherPossibleSearchItems = [];
  if($user){
    $otherPossibleSearchItems = explode(",", getConfigItem($user, "auto_search"));
    foreach($otherPossibleSearchItems as &$value){
      $value = strtolower(trim($value));
    }
  }
  
  foreach($headerData as $headerItem) {
    $haveASearchCondition = false;
    $searchType = gvfa("search_type", $headerItem);
    $key = gvfa("name", $headerItem);
    if($searchType  || array_search($key, $otherPossibleSearchItems) !== false) {
        if($haveASearchCondition) {
          $searchCondition .= " OR ";
        }
        $haveASearchCondition = true;
        $searchTokenName = $tableName . ".search_term";
        $searchColumn = extractSelectColumn($sql, $key);
        $searchCondition .= " " . $searchColumn;
        if($searchType == "start") {
          $searchCondition .= " LIKE '<" . $searchTokenName . "/>s%'";
        } else if($searchType == "equal") {
          $searchCondition .= " = '<" . $searchTokenName . "/>'";
        } else {
          $searchCondition .= " LIKE '%<" . $searchTokenName . "/>%'";
        }
        $searchCondition .= " ";
     }
  }
  //echo $sql . "*" . $searchCondition;
  //i build search sql entirely from the sql used to produce the list and any headerData items with a search_type
  if($sql  && $searchCondition) {
    $searchData = produceSearchData($sql, $searchCondition, $tableName, $primaryKeyName, $headerData, $toolsTemplate, $doNotRefresh);
    //echo "\n<p><font color=red>" . $sql . "</font><p>\n";
    //var_dump($searchData);
    if($searchData) {
      $out .=  "<form>\n";
      $out .= " Search: <input value='" . htmlspecialchars(gvfw($searchData["searchTerm"])) . "' id='" . $searchData["searchTerm"] . "' name='" . $searchData["searchTerm"] . "' onkeyup=\"" . str_replace("<id/>", "document.getElementById('" . $searchData["searchTerm"] . "').value", $searchData["onkeyup"] ). "\"></form>"; 
    }
  }
  $out .= "\n<div class='list' id='" . $tableId . "'>\n";

  $out .="<div class='listheader'>\n";
  $cellNumber = 0;
 
  foreach($headerData as &$headerCell) {
  	$out.= "<span class='headerlink' onclick='sortTable(event, " . $cellNumber . ")'>" . $headerCell['label'] . "</span>\n";
    $cellNumber++;
  }
  $out.= "<span class='headertool'>" .  $tableTools . "</span>\n";
  if($toolsTemplate) {
  
    $out .= "<span></span>\n";
  }
  $out .= "</div>\n";
  //$out .= "<div class='listbody' id='listbody'>\n";
  //var_dump(count($rows));
  //echo "<HR>";;
  for($rowCount = 0; $rowCount< count($rows); $rowCount++) {
    $row = $rows[$rowCount]; 
    $out .= "<div class='listrow'>\n";
    foreach($headerData as &$headerItem) {
      //var_dump($headerItem);
      $width = gvfa("width", $headerItem);
      if(!$width) {
        $width = 55;
      }
      $name = gvfa("name", $headerItem);
      $label = gvfa("label", $headerItem);
      $accentColor = gvfa("accent_color", $headerItem, "#66eeee");
      $function = gvfa("function", $headerItem);
      $raw = gvfa("raw", $headerItem);
      if (array_key_exists("type", $headerItem)){
        $type = $headerItem["type"];
      } else {
        $type = "text";
      }
      if (array_key_exists("template", $headerItem)){  //useful for having links outside the toolsTemplate section. we can ignore toolsTemplate in some situations
        $template = $headerItem["template"];
      } else {
        $template = "";
      }
      $out .= "<span>";
      $checkedString = " ";
      $value = $row[$name];
      if($function){ //allows us to have columns with values that are calculated from PHP
      
        $function =  tokenReplace($function, $row, $tableName) . ";"; 
        //echo $function . "<P>";
        try{
          $oldErrorReporting = error_reporting(0);
          eval('$value = ' . $function . ";");
          error_reporting($oldErrorReporting);
        }
        catch(Throwable  $err){
          //echo $err;
          $value = substr($value, 0, 40);
        }
 
        //echo $value . "<P>";
      }

      //echo $value . "=<P>";

      if (gvfa("changeable", $headerItem)) {
        $includeForInsert = gvfa("include_for_insert", $headerItem);
        $includeForInsertArray = explode(",", $includeForInsert);
        $extraForInsert = "";
        foreach($includeForInsertArray as $specificIncludeForInsert) {
          $specificIncludeForInsert = trim($specificIncludeForInsert);
          if($specificIncludeForInsert) { 
            if(strpos($specificIncludeForInsert, ":") !== false) { 
              $extraForInsert .=  $specificIncludeForInsert . ",";
            } else {
              $extraForInsert .=  $specificIncludeForInsert . ":" . intval($row[$specificIncludeForInsert]) . ",";
            }
          }
        }
        $extraForInsert = substr($extraForInsert, 0, -1);

        if($row[$name] == 1){
          $checkedString = " checked ";
          
        }
       
        $hashedEntities =  hash_hmac('sha256', $tableName . $primaryKeyName . $row[$primaryKeyName], $encryptionPassword);
        $row["hashed_entities"] = $hashedEntities;
        $elementId = $tableName  . "-" . $row[$primaryKeyName];
        if(($type == "color"  || $type == "text"  || $type == "number" || $type == "string") &&  $primaryKeyName != $name){
          if($type == "color" && $value == "") {
            $value = "#000000";
          }
          $out .= "<input id='" . $elementId  .  "' class='noupdate' style='width:" . $width  . "px;accent-color:" . $accentColor. "' onchange='genericListActionBackend(\"" . $name . "\",  this.value ,\"" . $tableName  . "\",\"" . $primaryKeyName  . "\",\"" . $row[$primaryKeyName] . "\",\""  . $hashedEntities . "\",\"" . $extraForInsert . "\")' value='" . $value . "'  name='" . $name . "' type='" . $type . "' />\n";
        } else if(($type == "checkbox" || $type == "bool")  &&  $primaryKeyName != $name) {
          $out .= "<input id='" . $elementId  .  "' class='noupdate' style='width:" . $width  . "px;accent-color:" . $accentColor. "' onchange='genericListActionBackend(\"" . $name . "\",this.checked,\"" . $tableName  . "\",\"" . $primaryKeyName  . "\",\"" . $row[$primaryKeyName] . "\",\""  . $hashedEntities . "\",\"" . $extraForInsert . "\")' name='" . $name . "' type='checkbox' value='1' " . $checkedString . "/>\n";
        } else {
          $out .= $row[$name];
        }
      } else {
        if($template != "") {
          $out .=  "<a href=\"" . tokenReplace($template, $row, $tableName) . "\">" . specialEscape($value, $raw) . "</a>";
        } else {
          $out .=  specialEscape($value, $raw);
        }
        
      }
      $out .= "</span>\n";
    }
    if($toolsTemplate) {
     //$out .=  $rowCount . "*" .  $row["code_template_id"];
      $out .= "<span>" . tokenReplace($toolsTemplate,  $row, $tableName) . "</span>\n";
    }
    $out .= "</div>\n";
  }
  //$out .= "</div>\n";
  $out .= "</div>\n";
  //var_dump(count($rows));
  if($sql) {
    $encryptedSql = encryptLongString($sql, $encryptionPassword);
    if($doNotRefresh) {
      $doNotRefresh = "true";
    } else {
      $doNotRefresh = "false";
    }
    $autoUpdateCall = sprintf(
      "autoUpdate(%s, %s, %s, %s, %s, " . $doNotRefresh . ",   %s)",
      json_encode($encryptedSql),
      json_encode(json_encode($headerData)),
      json_encode($tableId),
      json_encode($tableName),
      json_encode($primaryKeyName),
      json_encode($toolsTemplate)

  );
  $autoUpdateCallSafe = $autoUpdateCall;//htmlspecialchars($autoUpdateCall, ENT_QUOTES, 'UTF-8');


    //$out .= "<script>\nfunction updateGridNow(doNotDoAgain){\nautoUpdate('" . $encryptedSql . "','" . addslashes(json_encode($headerData)) . "','" . $tableId . "','" . $tableName . "','" . $primaryKeyName . "',doNotDoAgain,'" .  json_encode(str_replace("'", '"', $toolsTemplate))  . "')\n};\nupdateGridNow();\n</script>";
    $out .= "<script>\nfunction updateGridNow(doNotDoAgain){\n" . $autoUpdateCallSafe  . "\n};\nupdateGridNow();\n</script>";
  }
  return $out;
}



function replaceTokensAndQuery($sql, $data) {
  global $conn;
  $sql = tokenReplace($sql, $data);
  $result = mysqli_query($conn, $sql);
  return $result;
}

function tokenReplace($template, $data,  $tableName = "", $strDelimiterBegin = "<", $strDelimiterEnd = "/>", $escapeValues = false){
  Global $encryptionPassword;
  //var_dump($data);
  if($data && count($data) > 0) {
    foreach($data as $key => $value) {
      if(!is_array($value)) {
        if($escapeValues){
          $value = str_replace('"', '\"', $value);

          //$value = var_export((string)$value, true);
 
        }
        $template = str_replace($strDelimiterBegin . $key . $strDelimiterEnd, $value, $template);
      } else {
        if(array_is_list($value) && count($value) > 0 && is_array($value[0]) == false) {
          $values = implode(",", $value);
          $template = str_replace($strDelimiterBegin . $key . $strDelimiterEnd, $values, $template);
        }
      }
    }
    if($tableName!= "") {
      //echo $tableName . "+" . $tableName . "_id" . "+" . $data[$tableName . "_id"] . "<BR>";
      $hashedEntities = hash_hmac('sha256', $tableName . $tableName . "_id" . $data[$tableName . "_id"], $encryptionPassword);
      $template = str_replace($strDelimiterBegin . "hashed_entities" . $strDelimiterEnd, $hashedEntities, $template);
    }
  }
  return $template;
}

if (!function_exists('array_is_list')) {
  function array_is_list($arr)
  {
      if ($arr === []) {
          return true;
      }
      return array_keys($arr) === range(0, count($arr) - 1);
  }
}

function isImage($path) {
    $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    $imageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp', 'tiff', 'svg'];
    return in_array($extension, $imageExtensions, true);
}


function gvfw($name, $fail = false){ //get value from wherever
  $out = gvfa($name, $_REQUEST, $fail);
  if($out == "") {
    $out = gvfa($name, $_POST, $fail);
  }
  return $out;
}

function gvfa($name, $source, $fail = false){ //get value from associative
  if(isset($source[$name])) {
    return $source[$name];
  }
  return $fail;
}

function beginsWith($strIn, $what) {
//Does $strIn begin with $what?
	if (substr($strIn,0, strlen($what))==$what){
		return true;
	}
	return false;
}

function endsWith($strIn, $what) {
//Does $strIn end with $what?
	if (substr($strIn, strlen($strIn)- strlen($what) , strlen($what))==$what) {
		return true;
	}
	return false;
}

function nullifyOrNumber($number){
	$out = $number;
	if($number === "" || $number === NULL){
		$out = "NULL";
	}
	return $out;
}

function formatBytes($bytes, $precision = 2) {
  $units = ['bytes', 'kilobytes', 'megabytes', 'gigabytes', 'terabytes'];
  if ($bytes == 0) {
      return '0 bytes';
  }
  $base = log($bytes, 1024);
  $unitIndex = (int) floor($base);
  $size = round(pow(1024, $base - $unitIndex), $precision);
  return $size . ' ' . $units[$unitIndex];
}

function hour() {
  global $timezone;  
  $date = new DateTime("now", new DateTimeZone($timezone));//set the $timezone global in config.php
  $hour =  $date->format('G');
  return $hour;
}

/////////////////////////////////////////////////////////////////////////////////////
//if a user gets an email with an encryptedTenantId, they can create a user belonging to that tenant
function createUser($encryptedTenantId = NULL){
  Global $conn;
  Global $encryptionPassword;
  $errors = NULL;
  $date = new DateTime("now", new DateTimeZone('America/New_York'));//obviously, you would use your timezone, not necessarily mine
  $formatedDateTime =  $date->format('Y-m-d H:i:s'); 
  $password = gvfa("password", $_POST);
  $password2 = gvfa("password2", $_POST);
  $email = gvfa("email", $_POST);
  $fullName = gvfa("full_name", $_POST);
  if($password != $password2 || $password == "") {
  	$errors["password2"] = "Passwords must be identical and have a value";
  }
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
	$errors["email"] = "Invalid email format";
  }

  if(is_null($errors)) {
  	$encryptedPassword =  crypt($password, $encryptionPassword); //siteEncrypt($password); //we need one-way encryption for this, not siteEncrypt!
    $userList = userList();
    $tenantSql = "";
    $role = "normal";
    if(!$fullName) {
      $fullName = $email;
    }
    if (!$encryptedTenantId){
      $role = "admin"; //admin can alter the tenant and run reports.  super can do ANYTHING. normal can only do the basics
    }
    $sql = "INSERT INTO user(email, password, role, created, full_name) VALUES ('" . $email . "','" .  mysqli_real_escape_string($conn, $encryptedPassword) . "','" . $role . "','" . $formatedDateTime . "','" . mysqli_real_escape_string($conn, $fullName) . "')"; 
    if(count(userList()) == 0) {
      //if there are no users, create the first one as admin. we also need a Tenant and we need to add the user to that Tenant
      $sql = "INSERT INTO user(email, password, created, role) VALUES ('" . $email . "','" .  mysqli_real_escape_string($conn, $encryptedPassword) . "','" .$formatedDateTime . "','super')"; 
      $tenantSql = "INSERT INTO tenant(name, created) VALUES  ('First Tenant', '" . $formatedDateTime . "')";
    } else if ($encryptedTenantId){
      $tenantId = siteDecrypt($encryptedTenantId);
    } else {
      //also make a tenant for this user if there's just a new user
      $tenantName = "New";
      if(strpos($email, "@") > 0){
        $tenantName = explode("@", $email)[1];
      }
      $tenantSql = "INSERT INTO tenant(name, created) VALUES  ('" . mysqli_real_escape_string($conn, $tenantName) . " Tenant', '" . $formatedDateTime . "')";
    }
    //die($sql);
	  //echo $sql;
    //die();
    $result = mysqli_query($conn, $sql);
    $userId = mysqli_insert_id($conn);
    if($tenantSql || $encryptedTenantId){
      if($tenantSql ){
        $result = mysqli_query($conn, $tenantSql);
        $tenantId = mysqli_insert_id($conn);
      }
      $tenantSql = "INSERT INTO tenant_user(user_id, tenant_id, created) VALUES  (" . $userId . "," . $tenantId  . ",'" . $formatedDateTime . "')";
      $result = mysqli_query($conn, $tenantSql);
    }
    //updateTablesFromTemplate($id);
    //die("*" . $id);
    loginUser($_POST);
    header("Location: ?");
  } else {
  	return $errors;
  
  }
  return false;
}

function updatePasswordOnUserWithToken($email, $userPassword, $token){
  global $conn;
  global $encryptionPassword;
  $encryptedPassword = crypt($userPassword, $encryptionPassword);
  $sql = "UPDATE user SET password = '" . mysqli_real_escape_string($conn, $encryptedPassword) . "', reset_password_token = NULL WHERE reset_password_token='" . mysqli_real_escape_string($conn, $token) . "' AND email = '" . mysqli_real_escape_string($conn, $email) ."'";
  mysqli_query($conn, $sql);
}

function userList(){
  Global $conn;
  $userSql = "SELECT * FROM user";
  $thisDataResult = mysqli_query($conn, $userSql);
  if($thisDataResult) {
    $rows = mysqli_fetch_all($thisDataResult, MYSQLI_ASSOC);
  } else {
    $rows = [];
  }
  return $rows;
}

function buildUploadPath($table, $pkVal, $fieldName, $extension) {
   $uploadsDir = "uploads";
   if(!is_dir($uploadsDir)){
      mkdir($uploadsDir);
    }
    $tableUploadsPath = $uploadsDir . "/" . $table;
    if(!is_dir($tableUploadsPath)){
      mkdir($tableUploadsPath);
    }
    $assetFilePath = $tableUploadsPath . "/" . $fieldName . "-" . $pkVal . "." . $extension;
    return $assetFilePath;
}

function buildDeviceUploadPath($pkVal) {
   $uploadsDir = "device_uploads";
   if(!is_dir($uploadsDir)){
      mkdir($uploadsDir);
    }
    $greaterUploadsPath = $uploadsDir . "/" . $pkVal;
    if(!is_dir($greaterUploadsPath)){
      mkdir($greaterUploadsPath);
    }
    //echo $greaterUploadsPath  . "<BR>";
    return $greaterUploadsPath;
}

function handleUploadChunk($greaterTempPath, $destinationPath, $filename, $data, $cursor, $fileSize) {

    $tempFile = rtrim($greaterTempPath, '/\\') . DIRECTORY_SEPARATOR . $filename;
    $destFile = rtrim($destinationPath, '/\\') . DIRECTORY_SEPARATOR . $filename;
    //echo $tempFile . "<BR>";
    //echo $destFile . "<BR>";
    
    // Decode base64
    $decoded = base64_decode($data, true);
    if ($decoded === false) {
        return false;
    }

    $fp = fopen($tempFile, 'c+b');
    if (!$fp) {
        return false;
    }

    // Lock to prevent concurrent write chaos
    flock($fp, LOCK_EX);

    if (fseek($fp, $cursor) !== 0) {
        flock($fp, LOCK_UN);
        fclose($fp);
        return false;
    }

    $bytesWritten = fwrite($fp, $decoded);
    if ($bytesWritten === false) {
        flock($fp, LOCK_UN);
        fclose($fp);
        return false;
    }

    fflush($fp);

    // Get current size
    $stat = fstat($fp);
    $currentSize = $stat['size'];

    flock($fp, LOCK_UN);
    fclose($fp);

    // If complete, move to destination
    if ($currentSize >= $fileSize) {

        if (!is_dir($destinationPath)) {
            mkdir($destinationPath, 0777, true);
        }

        // Prefer rename if possible (atomic)
        if (!@rename($tempFile, $destFile)) {
            // fallback to copy if rename fails (e.g., different filesystem)
            if (!copy($tempFile, $destFile)) {
                return false;
            }
            // optional cleanup
            // unlink($tempFile);
        }
    }

    return $currentSize;
}

function download($path, $friendlyName, $content = ""){
    header("Cache-Control: no-cache private");
    header("Content-Description: File Transfer");
    header('Content-disposition: attachment; filename='.$friendlyName);
    header("Content-Type: application/whatevs");
    header("Content-Transfer-Encoding: binary");
    if($path){
      $file = file_get_contents($path);
      header('Content-Length: '. strlen($file));
      echo $file;
    } else {
      header('Content-Length: '. strlen($content));
      echo $content;
    }
    exit;
}

function genericSelect($id, $name, $defaultValue, $data, $event = "", $handler= "") {
	$out = "";
	$out .= "<select name='" . $name. "' id='" . $id . "' " . $event . "=\"" . $handler . "\">\n";
  $out .= "<option/>";
	foreach($data as $datum) {
		$value = gvfa("value", $datum);
		$text = gvfa("text", $datum);
    if($value == ""  && $text == ""){ //if it's just a list of items, then each is both $value and $text
      $value = $datum;
      $text = $datum;
    }
    if(!$text) { //if the array is just a list of scalar values:
      $value = $datum;
      $text = $datum;
    }
		$selected = "";
		if($defaultValue == $value) {
			$selected = " selected='true'";
		}
		if(!is_array($value)) {
      $out.= "<option " . $selected . " value=\"" . $value . "\">";
		}
		if(!is_array($text)) {
      $out.= $text;
		}
		$out.= "</option>";
	}
	$out.= "</select>";
	return $out;
}
 
function twosComplement16($value) {
    $value &= 0xFFFF; // force to 16 bits
    if ($value & 0x8000) {
        $value -= 0x10000;
    }
    return $value;
}

function timeDifferenceInMinutes($datetimeOld, $datetimeNew) {
  $dateOld = new DateTime($datetimeOld);
  $dateNew= new DateTime($datetimeNew);
  $interval = $dateOld->diff($dateNew);
  $minutes = ($interval->days * 24 * 60) + ($interval->h * 60) + $interval->i;
  return $minutes;
}

function stringToAscii($input) {
  $asciiCodes = [];
  $length = strlen($input);
  for ($i = 0; $i < $length; $i++) {
      echo $input[$i]  . " " . ord($input[$i]) . "<br>";
  }
  return $asciiCodes;
}

function eliminateExtraLinefeeds($input) {
  // Convert all line endings to Unix style (LF)inputinsertUpdateSql
  $input = str_replace("\r", "\n", $input);
  //$input = str_replace(chr(10), "X", $input);
  //$input = str_replace(["\r\n", "\r"], "\n", $input);
  //$input = str_replace(["\n\r", "\r"], "\n", $input);
  // Replace consecutive linefeeds with a maximum of two in a row
  $input = preg_replace("/\n{3,}/", "\n\n", $input);
  return $input;
}

function valueExistsElsewhere($table, $value, $columnName, $pkName, $pk, $tenantId, $acceptNull = true) {
    Global $conn;
    if($acceptNull && $value == "") {
      //echo "*****";
      return;
    }
    $table = filterStringForSqlEntities($table, true);
    $columnName = filterStringForSqlEntities($columnName, true);
    $escapedValue = mysqli_real_escape_string($conn, $value);
    $escapedPk = mysqli_real_escape_string($conn, $pk);
    $sql = "SELECT * FROM " . $table . " WHERE " . $columnName  . " = '" . $escapedValue . "' AND !(" . $pkName . "  = '" . $escapedPk . "' AND tenant_id='" . $tenantId . "')";
    $result = mysqli_query($conn, $sql);
    if($result) {
      $rows =  mysqli_fetch_all($result, MYSQLI_ASSOC);
      if($rows) {
        $record = $rows[0];
        //var_dump($record);
        return $record;
      }
    }
}

function getOrInsertNameRecord($tableName,  $tenantId,  $primaryKeyColumn,  $nameColumn,  $name) {
  global $conn;
  global $timezone;
  $date = new DateTime("now", new DateTimeZone($timezone));//set the $timezone global in config.php
  $formatedDateTime =  $date->format('Y-m-d H:i:s');
  // Check for existing record
  $tableName = filterStringForSqlEntities($tableName, true);
  $primaryKeyColumn = filterStringForSqlEntities($primaryKeyColumn, true);
  $nameColumn = filterStringForSqlEntities($nameColumn, true);
  $selectSql = "SELECT  " . $primaryKeyColumn . " FROM " . $tableName  . " WHERE tenant_id = " . intval($tenantId) . " AND " . $nameColumn . "='" . mysqli_real_escape_string($conn, $name)  . "' LIMIT 1";
  $result = mysqli_query($conn, $selectSql);
  if($result) {
    $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
    if(count($rows) > 0) {
      $row = $rows[0];
      return $row[$primaryKeyColumn];
    }
  }
  // Insert new record
  $insertSql = "INSERT INTO " . $tableName ." (tenant_id,  " . $nameColumn . ", created) VALUES (" . intval($tenantId) . ",'" . mysqli_real_escape_string($conn, $name)  . "','" . $formatedDateTime . "')";
  $result = mysqli_query($conn, $insertSql);
  $id = mysqli_insert_id($conn);
  return $id;
}

function insertUpdateSql($conn, $tableName, $primaryKey, $data) {
  //this function is a serious mess and makes assumptions about your naming convention, but it can do amazing things, including add records to mapping tables to create many-to-many relationships
  //var_dump($_POST);
  $sql = "";
  $laterSql = "";
  $_dataRaw = gvfa("_data", $data); 
  $whereClauseString = "<whereclause/>";
  //var_dump($_POST);
  if($_dataRaw){
    $_data = json_decode($_dataRaw, true);
    if($tableName != "user") {
      $_data[] = array("name"=>"tenant_id", "type"=>"hidden");
    }
  }
  // Check if a primary key is provided
  $sanitizedKeys = [];
  $dataToScan = $_data;
  $date = new DateTime("now", new DateTimeZone('America/New_York'));//obviously, you would use your timezone, not necessarily mine
  $formatedDateTime =  $date->format('Y-m-d H:i:s'); 
  if(!$_data){
    $dataToScan = $data;
    die();//don't worry about this case
  }
  $isInsert = true;
  if (!empty($primaryKey) && implode(",", array_values($primaryKey)) != "") {
    $isInsert = false;
  }
  foreach ($dataToScan as $datum) {
    $column = $datum["name"];
    //echo $column ."<BR>";
    $type =  strtolower(gvfa("type", $datum, ""));
    $value = gvfa($column, $data, "");
    if(!beginsWith($column, "_")  && !array_key_exists($column, $primaryKey)) {
      //echo  $column . "=" . $value . ", " . $type . "<BR>";
      $skip = false;
      if($type == "many-to-many") {
        if ($isInsert) {
          $skip  = true;
        }
      } else if($type == "time" && $value == "") {
        $skip  = true;

      } else if($column == "last_known_device_modified" || $column == "created" || $column == "modified"  || $type=="datetime") {
        if($type == "datetime" && $value=="" && $column != "created" && $column != "modified" ){
          $sanitized = 'NULL';
        } else {
          $sanitized = "'" . $formatedDateTime . "'";
        }
      } else if ($column == "expired"){
        $skip = true;
      } else if(($type == "bool"  || $type == "checkbox") && !$value){
        $sanitized = '0';
      //} else if ((beginsWith($type, "select")) && $value === "") {
        //$sanitized = 'NULL';
      } else if ((beginsWith($type, "number")  ||  $type == "int" ) && $value === "") {
        $sanitized = 'NULL';
      } else if (beginsWith($type, "string") && $value === "") {
        //echo $type . "=" . $column . "<BR>";
        $sanitized = 'NULL';
      } else {
        $sanitized = "'" . mysqli_real_escape_string($conn, $value) . "'";
      }
      if(!$skip ){
        $sanitizedData[] = $sanitized;
        //echo $column . "<BR>";
        //echo  $column . "=" . $sanitized . ", " . $type . "<BR>";
        $sanitizedKeys[] = $column;
      }
    }
  }
 
  if (!$isInsert) {
      // Update the existing record
      $sanitizedData = [];
      $updateFields = [];
      //$sanitizedKeys = [];
      foreach ($dataToScan as $datum) {
        //var_dump($datum);
        $column = $datum["name"];
        $template = gvfa( "template", $datum);
        $type =  strtolower(gvfa("type", $datum, ""));
        $value = gvfa($column, $data, "");
        if($value == ''  && $column == "modified"){
          $value = $formatedDateTime;
        }
        //echo  $column . "=" . $value . ", " . $type . "<BR>";
        if($type == "many-to-many"  &&  gvfw("_have_changed_many_to_many") == 1) {
          $mappingTable = gvfa("mapping_table", $datum);
          $countingColumn = gvfa("counting_column", $datum);
          $existingIds = gvfw("_dest" . $column . "_old_many_to_many");
          //need to calculate $goneIds and $newIds
          $laterSql .= "\nDELETE FROM " . $mappingTable . " WHERE <whereclause/> ";
          //$laterSql .= " AND " . $column . " IN (" . $goneIds . ")";
          if($tableName  != "user" &&  $tableName  != "tenant"){
            $laterSql .= "AND tenant_id='".  $data["tenant_id"] .  "'"; 
          }
          $laterSql .= ";";
          $count = 1;
          $extraM2MColumns = "";
          $extraM2MValues = "";
          /*
          echo $column . "\n";
          echo "<br><br>\n\n";
          var_dump($_POST);
          echo "<br><br>\n\n";
          var_dump($value);
          */
          if($value){;
            foreach($value as $valueItem){
              if($countingColumn) {
                $extraM2MColumns = ", " .$countingColumn;
                $extraM2MValues = ", " . $count;
              }
              $insertSql = "\n INSERT INTO " . $mappingTable . "(<tenant_id/> " . implode(",", array_keys($primaryKey)) . "," . $column . ",created" . $extraM2MColumns  . ") VALUES(<tenant_id_value/> '" . implode("','", array_values($primaryKey)) . "','" . $valueItem . "','" .  $formatedDateTime . "'" . $extraM2MValues . ");\n";
              if($tableName  != "user" && $tableName  != "tenant"){
                $insertSql = str_replace("<tenant_id/>", "tenant_id,", $insertSql);
                $insertSql = str_replace("<tenant_id_value/>", $data["tenant_id"] . ",", $insertSql);
              } else {
                $insertSql = str_replace("<tenant_id/>", "", $insertSql);
                $insertSql = str_replace("<tenant_id_value/>", "", $insertSql);
              }
              $laterSql .= $insertSql;
              $count++;
            }
          }
        } else if($type == "many-to-many") {
          //do nothing with column
        } else if($column == "expired"  && $value == ""){
        } else if($type == "time" && $value == "") {
        } else if($type == "json") {
          $jsonData = assembledJsonData(json_decode($template, true), $column, $_POST);
          //var_dump($column);
          //var_dump($template);
          //var_dump($jsonData);
          $sanitized = json_encode($jsonData);
          $updateFields[] =   "`$column` =  '$sanitized'";
        } else if ($column != "created" && !beginsWith($column, "_")  && array_key_exists($column, $primaryKey) == false) {
          //echo $column .  " " . $value . "<BR>";
          if($type == "datetime" && $value=="" && $column != "created" && $column != "modified") {
            $sanitized = "NULL";
          } else if(($type == "bool"  || $type == "checkbox") && !$value){
            $sanitized = '0';
          } else if ((beginsWith($type, "number") || beginsWith($type, "int") || $type == "select" ) &&  $value === "") {
            $sanitized = 'NULL';
          } else {
            //echo $column .  "*" . $value . "<BR>";
            if(!is_array($value)) {
              $sanitized = "'" . mysqli_real_escape_string($conn, $value) . "'";
            }
          }

          $updateFields[] = "`$column` =  $sanitized";
        }
      }
      //die("!");
      $updateFieldsString = implode(', ', $updateFields);

      $whereClause = [];
      foreach ($primaryKey as $key => $value) {
          $whereClause[] = "`$key` = '$value'";
      }

      $whereClauseString = implode(' AND ', $whereClause);
      
      $sql .= "UPDATE `$tableName` SET $updateFieldsString WHERE $whereClauseString;";
  } else {
      // Insert a new record
      $columns = "`" . implode('`, `', $sanitizedKeys) . "`";
      $values = implode(", ", $sanitizedData);
      
      $sql .= "INSERT INTO `$tableName` ($columns) VALUES ($values);";
  }
  $laterSql = str_replace("<whereclause/>", $whereClauseString, $laterSql);
  //die($sql . $laterSql );
  return $sql . $laterSql ;
}

function blendColors($color1, $color2) {
  // Convert hex colors to RGB
  $rgb1 = sscanf($color1, "#%02x%02x%02x");
  $rgb2 = sscanf($color2, "#%02x%02x%02x");
  // Blend the colors
  $result = "#";
  for ($i = 0; $i < 3; $i++) {
      $blended = ($rgb1[$i] + $rgb2[$i]) / 2;
      $result .= str_pad(dechex($blended), 2, '0', STR_PAD_LEFT);
  }
  return $result;
}

function generateCurrentUrl() {
  // Determine the protocol
  $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
  $host = $_SERVER['HTTP_HOST'];
  $scriptName = $_SERVER['SCRIPT_NAME'];
  $fullUrl = $protocol . $host . $scriptName;
  return $fullUrl;
}

function encryptLongString($plaintext, $password) {
    // Generate a random initialization vector
    $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length('aes-256-cbc'));
    // Encrypt the plaintext using AES-256-CBC algorithm
    $ciphertext = openssl_encrypt($plaintext, 'aes-256-cbc', $password, 0, $iv);
    $iv = str_pad($iv, 16, "\0");
    // Encode the ciphertext and IV as base64 strings
    $ivBase64 = base64_encode($iv);
    $ciphertextBase64 = base64_encode($ciphertext);
    // Concatenate IV and ciphertext with a separator
    return $ivBase64 . ':' . $ciphertextBase64;
}

function decryptLongString($encryptedData, $password) {
    // Split the IV and ciphertext from the encrypted data
    list($ivBase64, $ciphertextBase64) = explode(':', $encryptedData, 2);
    // Decode the IV and ciphertext from base64 strings
    $iv = base64_decode($ivBase64);
    $ciphertext = base64_decode($ciphertextBase64);
    $iv = str_pad($iv, 16, "\0");
    // Decrypt the ciphertext using AES-256-CBC algorithm
    $plaintext = openssl_decrypt($ciphertext, 'aes-256-cbc', $password, 0, $iv);
    // Return the decrypted plaintext
    return $plaintext;
}

function sanitizeForJson($input) {
  // Define a regex pattern to match illegal characters
  // This pattern matches any character outside the legal JSON character set
  // \x20-\x7E covers the visible ASCII characters excluding control characters
  // \u0800-\uFFFF covers additional Unicode characters
  $illegalCharsPattern = '/[^\x20-\x7E\x80-\xFF\u0100-\uFFFF]/u';
  // Replace illegal characters with spaces
  $sanitizedInput = preg_replace($illegalCharsPattern, ' ', $input);
  return $sanitizedInput;
}

function isValidPHP($code) {
  // Wrap the code with PHP tags if they are not already present
  if (strpos($code, '<?php') === false) {
      $code = '<?php ' . $code;
  }
  // Use token_get_all to tokenize the PHP code
  $tokens = token_get_all($code);
  // Remove the first token if it's T_OPEN_TAG, to allow parsing in a block
  if ($tokens[0][0] === T_OPEN_TAG) {
      array_shift($tokens);
  }
  // Rebuild the code without the opening PHP tag
  $codeWithoutTags = '';
  foreach ($tokens as $token) {
      if (is_array($token)) {
          $codeWithoutTags .= $token[1];
      } else {
          $codeWithoutTags .= $token;
      }
  }
  // Use linting to check if the code is valid
  $tempFile = "gottaHaveSomething1";
  $tempDir = sys_get_temp_dir();
  if (is_writable($tempDir)) {
    $tempFile = @tempnam($tempDir, 'php');
  }
  if($tempFile == "") {
    $tempFile = "gottaHaveSomething2";
  }
  file_put_contents($tempFile, '<?php ' . $codeWithoutTags);
  $result = shell_exec('php -l ' . escapeshellarg($tempFile));
  unlink($tempFile);
  return strpos($result, 'No syntax errors detected') !== false;
}

function getColumns($tableName) {
  global $conn;
  $sql = "SHOW COLUMNS FROM " . filterStringForSqlEntities($tableName) . ";"; //watch out for sql injection!
  $result = mysqli_query($conn, $sql);
 
  if($result) {
    $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
    //var_dump($rows);
    $columnNames = array_column($rows, 'Field');
    return $columnNames;
  }
}


function getAssociatedRecords($commandTypeId, $tenantId){
  global $conn;
  //first figure out if we have an associated table: 
  $sql = "SELECT associated_table, value_column, name_column FROM command_type WHERE command_type_id=" . intval($commandTypeId) . " AND tenant_id=" . intval($tenantId);
  //echo $sql;
  $result = mysqli_query($conn, $sql);
  if($result) {
    $row = $result->fetch_assoc();
    if($row){
      $table = $row["associated_table"];
			$valueColumn = $row["value_column"];
      $nameColumn = $row["name_column"];
      if(!$nameColumn){
        $nameColumn = "name";
      }
			//my framework kinda depends on single-column pks having the name of the table with "_id" tacked on the end. if you're doing something different, you might have to store the name of your pk
			if($valueColumn && $table) {
				$sql = "SELECT ". $nameColumn . ", " . $table . "_id AS id," . $valueColumn . " FROM " . $table . " WHERE tenant_id=" . $tenantId . " ORDER BY name";
				//echo $sql;
				$subResult = mysqli_query($conn, $sql);
				if($subResult) {
					$rows = mysqli_fetch_all($subResult, MYSQLI_ASSOC);
          return $rows;
        }
      }
    }
  }
}

function deleteLink($table, $pkName, $extraData = "") {
  if($extraData  && !beginsWith($extraData, "&")){
    $extraData = "&" . $extraData;
  }
  $out = "<a id='delete:" . $table . "-" .$pkName . "-<" . $pkName . "/>' href='#' onclick='deleteEntity(\"" . $table . "\",\"" . $pkName . "\",\"<" . $pkName . "/>\",\"<hashed_entities/>\",\"" . $extraData . "\")'>Delete</a>";
  //$out = "<a onclick='return confirm(\"Are you sure you want to delete this " . $table . "?\")' href='?table=" . $table . "&action=delete&" . $pkName . "=<" . $pkName . "/>&hashed_entities=<hashed_entities/>" . $extraData ."'>Delete</a>";
  return $out;
}

//this permissions model applies to reports with roles, but it could apply to other things
//like device management and the automation editor, among other things
function canUserDoThing($user, $thingRole){
  $userRole = $user["role"];
  if($userRole == "super"){
    return true;
  }
  if($userRole == $thingRole || !$thingRole){
    return true;
  }
  if($thingRole != "super"  && $userRole == "admin"){
    return true;
  }
  if(($thingRole != "super" && $thingRole != "admin")  && $userRole == "subadmin"){
    return true;
  }
  return false;
}

function previousReportRuns($user, $reportId) {
  global $conn;
  $tableName = "report_log";
  $pkName = "report_log_id";
  //var_dump($user);
  $sql = "SELECT report_log_id, report_id, run, records_returned, runtime, `sql`, tenant_id FROM report_log WHERE report_id=" . intval($reportId) . " AND tenant_id=" . intval($user["tenant_id"]) . " AND user_id=" . intval($user["user_id"]) . " ORDER BY run DESC";
  $result = mysqli_query($conn, $sql);
  $out = "";
  
  if($result) {
    $reportRuns = mysqli_fetch_all($result, MYSQLI_ASSOC);
    $toolsTemplate = "<a href='?action=rerun&table=report&report_log_id=<report_log_id/>'>Re-Run</a> ";
    $headerData = array(
      [
        'label' => 'report log id',
        'name' => 'report_log_id',
        'changeable' => false,
        'type' => 'hidden'
      ],
      [
        'label' => 'run',
        'name' => 'run',
        'changeable' => false,
        'type' => 'datetime'
      ],
      [
        'label' => 'count',
        'name' => 'records_returned',
        'changeable' => false,
        'type' => 'int'
      ],
      [
        'label' => 'runtime',
        'name' => 'runtime',
        'changeable' => false,
        'type' => 'int'
      ],
      [
        'label' => 'sql',
        'name' => 'sql',
        'changeable' => false,
        'search_type' => 'anywhere', //how one puts a search form looking at a column in genericTable
        'raw'=> true,
        'function' => 'colorizeByHash(0, "<sql/>", 40, "background-color", 50, 70)',
        //'function' => 'colorizeAndTooltipify("<sql/>")',
        'type' => 'string'
      ],
      [
        'label' => 'specified entities',
        'name' => 'sql',
        'changeable' => false,
        'raw'=> true,
        'function' => 'specifiedEntities("<sql/>", $row, "' . getConfigItem($user, "specific_entities") . '")', //specific_entities can be changed in the tenant editor
        'type' => 'string'
      ]
        
    );
    //where i used to make an out-of-genericTable call to produceSearchData();
    //genericTable($rows, $headerData = NULL, $toolsTemplate = NULL, $sql = null, $tableName = "", $primaryKeyName = "", $doNotRefresh = true, $tableTools = '')
    $out = genericTable($reportRuns, $headerData, $toolsTemplate, $sql, $tableName, "", true, "");
  }
  return $out;
}


function produceSearchData(&$sql, $searchCondition, $tableName, $pkName, $headerData, $toolsTemplate, $doNotRefresh){
  global $encryptionPassword;
  $searchTermName = $tableName . ".search_term";
  $extraData = [];
  $searchSql = addWhereAndCondition($sql, $searchCondition);
  $encryptedSql = encryptLongString($searchSql, $encryptionPassword);
  $additionalSearchParamJSON = '{"' . $searchTermName . '":document.getElementById("' . $searchTermName . '").value';
  $additionalSearchParamJSON .= "}";
  if($doNotRefresh) {
    $doNotRefresh = "true";
  } else {
    $doNotRefresh = "false";
  }
  $onKeyUp = sprintf(
      "autoUpdateLevel++;\nautoUpdate(%s, %s, %s, %s, %s, " . $doNotRefresh . ", %s, %s, autoUpdateLevel)",
      json_encode($encryptedSql),
      json_encode(json_encode($headerData)),
      json_encode("list-" . $tableName),
      json_encode($tableName),
      json_encode($pkName),
      json_encode($toolsTemplate),
      $additionalSearchParamJSON
  );
  $safeOnKeyUp = htmlspecialchars($onKeyUp, ENT_QUOTES, 'UTF-8');
  $searchData = [
        //"action"=>"run",
        //"table" =>  $tableName,
        "searchTerm"=> $searchTermName,
        "onkeyup" =>$safeOnKeyUp
  ];
  return $searchData;
}

function getConfigItem($data, $key, $jsonColumn = "preferences"){
    $jsonData = gvfa($jsonColumn, $data);
    if($jsonData){
      $dataArray = json_decode($jsonData, true);
      return gvfa($key, $dataArray);
    }
}

function getPreferencesTemplateJson($path = "./preferences_template.json") {
  $content = file_get_contents($path);

  if ($content === false) {
      return '{"error": "No template found!"}';
  }
  return $content;
}

//looks at SQL and pulls out the human-readable names of entities mentioned in it if they are properly defined in $config
//it might make sense to cache the results of the SQL queries this performs, because they can hammer a DB on a long list of report records
function specifiedEntities($sql, $valuesRecord, $config = ""){
  global $conn;
  //var_dump($valuesRecord);
  $out = "";
  if($config == "") {
    //config is defined as table_name,primary_key,human_readable_column,extra_lookup_parameter,other_lookup_parameter,...;...
    $config = "device,device_id,name;device_feature,device_feature_id,name,tenant_id";
  }
  $configItems = explode(";", $config);
  foreach($configItems as $configItem) {
    $configDetails = explode(",", $configItem);
    $table = filterStringForSqlEntities(trim($configDetails[0]), true);
    $pk = filterStringForSqlEntities(trim($configDetails[1]), true);
    $humanReadable = filterStringForSqlEntities(trim($configDetails[2]), true);
    $pkValInSql = getSqlParameter($sql, $pk);
    $lookupSql = "SELECT " . $humanReadable . " FROM " . $table . " WHERE " . $pk . "='" . $pkValInSql . "'";
    for($additionalCount = 3; $additionalCount < count($configDetails); $additionalCount++) {
      if(count($configDetails) > $additionalCount ){
        $additionalParameter = trim($configDetails[$additionalCount]);
        if($additionalParameter) {
          $lookupSql  .= " AND " . $additionalParameter . "='<" . $additionalParameter . "/>'";
        }
      }
    }
    $lookupSql =  tokenReplace($lookupSql, $valuesRecord, $table);
    //for debugging:
    //$out .= "|" . $lookupSql;
    if($pkValInSql) {
      $result = mysqli_query($conn, $lookupSql);
      if($result) {
        $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
        if($rows && count($rows) > 0) {
          $lookedUpValue = $rows[0][$humanReadable];
          $out .= "<div>" . $table . ": " . $lookedUpValue . "</div>";
        }
      }
    }
  }
  return $out;
}


//look through SQL and try to find the value of a parameter specified in it.  for example, if the SQL looks like "SELECT * FROM device_log WHERE device_id = 1 AND energy_percentage is not null ORDER BY device_log_id desc LIMIT 0, 300" and the parameter is "device_id" then it will return 1
//i use it to quickly summarize what device/device_feature is being specified by the SQL in a report
function getSqlParameter($sql, $parameter) {
    $pattern = '/\b' . preg_quote($parameter, '/') .
               '\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s,)\r\n]+))/i';
    if (preg_match($pattern, $sql, $matches)) {
        if ($matches[1] !== '') {
            return $matches[1];
        }
        if ($matches[2] !== '') {
            return $matches[2];
        }
        return $matches[3];
    }
    return null;
}

//based on the hash of $text, wrap it in a div with a color determined by that hash to colorize it
//i use it to quickly distinguish blocks of SQL that may be very similar
//also adds a tooltip to show all of the SQL when mousing over
function colorizeByHash($mode, $text, $limit, $property = "color", $colorPartOne = 65, $colorPartTwo = 65) {
  $out = "<div title=\"" . htmlspecialchars($text)  . "\" style=\"cursor:help;" . $property;
  if($mode == 0) {
    $out .=   ':hsl(' . (hexdec(substr(md5($text), 0, 6)) % 360) . ', ' . $colorPartOne . '%, ' . $colorPartTwo . '%)"'; //where our hash determines hue, colorPartOne is saturation and colorPartTwo is lightness
  } else if($mode == 1) {
    $out .=   ':hsl(' . $colorPartOne . ', ' .  (hexdec(substr(md5($text), 0, 2)) % 100) . '%, ' . $colorPartTwo . '%)"'; //where colorPartOne is hue, our hash determines saturation, and colorPartTwo is lightness
  } else if($mode == 2) {
    $out .=   ':hsl(' . $colorPartOne . ', ' .  $colorPartTwo . '%, ' . (hexdec(substr(md5($text), 0, 2)) % 100) . '%)"'; //where colorPartOne is hue, colorPartTwo is saturation, and our hash determines lightness
  } else {
    $out .=   ':#' . hexdec(substr(md5($text), 0, 6)) . '"';
  }
  $out .= '>' . htmlspecialchars(substr($text, 0, $limit)) . '</div>'; //where colorPartOne and colorPartTwo are ignored and our hash directly determines color
  return $out;
}
  
////////////////////////////////////
//SQL manipulation functions///////
//////////////////////////////////


function extractSelectColumn($sql, $column) {
    // 1. Isolate the top-level SELECT clause (ignoring nested subqueries)
    $selectClause = extractTopLevelSelect($sql);
    if ($selectClause === null) {
        return null;
    }
    // 2. Build regex to match the column with an optional table alias
    // Handles optional backticks around both the alias and the column name
    $escapedCol = preg_quote($column, '/');
    $pattern = '/(?:`?([a-zA-Z0-9_]+)`?\s*\.\s*)?`?\b' . $escapedCol . '\b`?/i';

    if (preg_match($pattern, $selectClause, $matches)) {
        $alias = $matches[1] ?? '';

        if ($alias !== '') {
            return "`{$alias}`.`{$column}`";
        }

        return "`{$column}`";
    }

    return "`{$column}`";
}

/**
 * Helper to extract everything between the first SELECT and its matching FROM,
 * safely skipping over any parentheses (like subqueries or functions).
 */
function extractTopLevelSelect($sql) {
    // Find the start of the first SELECT keyword
    if (!preg_match('/\bSELECT\b/i', $sql, $match, PREG_OFFSET_CAPTURE)) {
        return null;
    }

    $startPos = $match[0][1] + strlen($match[0][0]);
    $length = strlen($sql);
    $depth = 0;

    for ($i = $startPos; $i < $length; $i++) {
        $char = $sql[$i];

        if ($char === '(') {
            $depth++;
        } elseif ($char === ')') {
            $depth = max(0, $depth - 1);
        } elseif ($depth === 0) {
            // Check for top-level FROM keyword
            if (preg_match('/^\bFROM\b/i', substr($sql, $i))) {
                return substr($sql, $startPos, $i - $startPos);
            }
        }
    }

    // Fallback if there is no FROM clause (e.g., "SELECT 1 AS id")
    return substr($sql, $startPos);
}


function addWhereAndCondition($sql, $newCondition) {
    if (!$newCondition) {
        return $sql;
    }
    $sql = trim($sql);
    // Strip trailing semicolon temporarily if present
    $hasSemicolon = endsWith($sql, ';');
    if ($hasSemicolon) {
        $sql = rtrim($sql, ';');
    }
    // Trailing clauses that must come AFTER a WHERE clause
    $trailingPattern = '/\b(GROUP\s+BY|HAVING|ORDER\s+BY|LIMIT)\b/i';
    // Check if a top-level WHERE clause already exists
    if (preg_match('/\bWHERE\b/i', $sql)) {
        // Match everything from WHERE up to the next major clause or the end of the query
        $wherePattern = '/(\bWHERE\b\s*)(.*?)(?=\s*\b(?:GROUP\s+BY|HAVING|ORDER\s+BY|LIMIT)\b|\Z)/is';
        
        $sql = preg_replace_callback($wherePattern, function($matches) use ($newCondition) {
            $whereKeyword = $matches[1];
            $existingConditions = trim($matches[2]);
            // Wrapping existing conditions in () prevents bugs if they contain 'OR'
            return "{$whereKeyword}({$existingConditions}) AND ({$newCondition})";
        }, $sql, 1);
    } else {
        // No WHERE clause exists: insert before GROUP BY, HAVING, ORDER BY, or LIMIT
        if (preg_match($trailingPattern, $sql)) {
            $sql = preg_replace($trailingPattern, "WHERE ($newCondition) $1", $sql, 1);
        } else {
            // Append to the end
            $sql .= " WHERE ($newCondition)";
        }
    }
    return trim($sql) . ($hasSemicolon ? ';' : '');
}

function setLimitClause($sql, $newLimit, $onlyIfNotOne= false) {
    if ($newLimit === null || $newLimit === '') {
        return $sql;
    }

    $sql = trim($sql);

    // Strip trailing semicolon temporarily if present
    $hasSemicolon = endsWith($sql, ';');
    if ($hasSemicolon) {
        $sql = rtrim($sql, ';');
    }

    // Matches LIMIT 10, LIMIT 10, 20, or LIMIT 10 OFFSET 20
    $patternLimit = '/\bLIMIT\b\s+(\d+)(?:\s*(?:,|\bOFFSET\b)\s*\d+)?\s*$/i';

    if (preg_match($patternLimit, $sql, $matches)) {

        // If onlyIncrease, preserve LIMIT 1
        if ($onlyIfNotOne && (int)$matches[1] <= 1) {
            return trim($sql) . ($hasSemicolon ? ';' : '');
        }

        // Replace existing LIMIT clause
        $sql = preg_replace($patternLimit, "LIMIT $newLimit", $sql);

    } else {
        // Append LIMIT to the end
        $sql .= " LIMIT $newLimit";
    }

    return trim($sql) . ($hasSemicolon ? ';' : '');
}


function setOrderByClause($sql, $newOrderBy) {
    if(!$newOrderBy) {
      return $sql;
    }
    // Normalize spacing for consistent regex matching
    $sql = trim($sql);

    // Regex pattern to detect ORDER BY and LIMIT clauses
    $patternOrder = '/\bORDER\s+BY\b[^)]*(?=\bLIMIT\b|\Z)/i';
    $patternLimit = '/\bLIMIT\b/i';

    if (preg_match($patternOrder, $sql)) {
        // Replace existing ORDER BY
        $sql = preg_replace($patternOrder, "ORDER BY $newOrderBy ", $sql);
    } elseif (preg_match($patternLimit, $sql)) {
        // Insert ORDER BY before LIMIT
        $sql = preg_replace($patternLimit, "ORDER BY $newOrderBy LIMIT", $sql, 1);
    } else {
        // Append ORDER BY to the end
        $sql .= " ORDER BY $newOrderBy";
    }
    return trim($sql);
}

function splitSqlCommands($sql) {
  $commands = [];
  $length = strlen($sql);
  $buffer = '';
  $in_string = false;
  $string_char = '';
  $in_single_line_comment = false;
  $in_multi_line_comment = false;
  for ($i = 0; $i < $length; $i++) {
      $char = $sql[$i];
      $next_char = $i + 1 < $length ? $sql[$i + 1] : '';
      // Handle end of single-line comment
      if ($in_single_line_comment && ($char === "\n")) {
          $in_single_line_comment = false;
      }
      // Handle end of multi-line comment
      if ($in_multi_line_comment && $char === '*' && $next_char === '/') {
          $in_multi_line_comment = false;
          $buffer .= '*/';
          $i++; // skip '/'
          continue;
      }
      if ($in_single_line_comment || $in_multi_line_comment) {
          $buffer .= $char;
          continue;
      }
      // Handle start of single-line comment
      if (!$in_string && $char === '-' && $next_char === '-') {
          $in_single_line_comment = true;
          $buffer .= '--';
          $i++;
          continue;
      }
      // Handle start of multi-line comment
      if (!$in_string && $char === '/' && $next_char === '*') {
          $in_multi_line_comment = true;
          $buffer .= '/*';
          $i++;
          continue;
      }
      // Handle start of string
      if (!$in_string && ($char === '\'' || $char === '"')) {
          $in_string = true;
          $string_char = $char;
      }
      // Handle end of string
      elseif ($in_string && $char === $string_char) {
          // Check if this is an escaped quote (e.g., '' or "")
          if ($i + 1 < $length && $sql[$i + 1] === $string_char) {
              // Escaped quote, skip next character
              $buffer .= $char;
              $i++;
              $char = $sql[$i];
          } else {
              $in_string = false;
          }
      }
      // Split on semicolon if not inside a string or comment
      if (!$in_string && !$in_single_line_comment && !$in_multi_line_comment && $char === ';') {
          $trimmed = trim($buffer);
          if ($trimmed !== '') {
              $commands[] = $trimmed;
          }
          $buffer = '';
      } else {
          $buffer .= $char;
      }
  }

  // Add last command if any
  $trimmed = trim($buffer);
  if ($trimmed !== '') {
      $commands[] = $trimmed;
  }

  return $commands;
}


function splitSqlCommandsWithComments($sql){
    // 1) Re-use your proven splitter
    $chunks = splitSqlCommands($sql);
    // 2) Inspect each chunk for a leading "--" comment
    $out = [];

    foreach ($chunks as $chunk) {
        $chunk   = ltrim($chunk);        // ignore leading blanks/newlines
        $comment = '';
        $stmt    = $chunk;
        if (preg_match('/^--[^\r\n]*/', $chunk, $m)) {
            $commentLine = $m[0];                    // -- something
            $comment     = trim(substr($commentLine, 2));   // strip --
            $stmt        = trim(substr($chunk, strlen($commentLine)), "\r\n");
        }
        if($stmt != "") {
          $out[] = [
              'comment' => $comment,
              'sql'     => $stmt
          ];
        }
    }

    return $out;
}
////////////////////////////////////
//END SQL manipulation functions///
//////////////////////////////////

function doReport($reportId, $reportLogId = null, $outputFormat = ""){
  Global $conn, $user;
  $tenantId = $user["tenant_id"];
  $historicDataObject = null;
  $count = 0;
  if($reportLogId != null) {
    $sql = "SELECT data, report_id FROM report_log WHERE report_log_id = " . intval($reportLogId) . " AND tenant_id=" . intval($tenantId) . " AND user_id=" . intval($user["user_id"]);
   
    $historyResult = mysqli_query($conn, $sql);
    if($historyResult) {
      $historyData = mysqli_fetch_array($historyResult);
      if($historyData){
        $data = $historyData["data"];
        $reportId = $historyData["report_id"];
        //var_dump($data);
        //trouble with carriage feeds:
 
        $data = sanitizeForJson($data);
 
        $historicDataObject = json_decode($data, true);
 
      }
    }
  }
  //$displayDropdownConfig = json_decode('[{"text":"web","value":"web"},{"text":"CSV","value":"CSV"}]');
  $editButton = "<a href='?table=report&report_id=" . $reportId . "' class='basicbutton'>edit</a>";
  $reRunButton = "<a href='?action=fetch&table=report&report_id=" . $reportId . "' class='basicbutton'>run</a>";
  $displayButtons = "<a class='basicbutton' href='?table=report&report_log_id=" . $reportLogId . "&report_id=" . $reportId . "&action=fetch&output_format=csv'>download CSV</a>";
  //$displayDropdown = genericSelect("output_format", "output_format", $outputFormat, $displayDropdownConfig);
  $sql = "SELECT * FROM report WHERE report_id=" . intval($reportId) . " AND tenant_id=" . intval($tenantId);
  //die($sql);
  $result = mysqli_query($conn, $sql);
  $unfoundName = "unnamed";
  $data = "";
  $out = "";
  $postProcessing = "";
  $errors = [];
  $ran = false;
  $date = new DateTime("now", new DateTimeZone('America/New_York'));//obviously, you would use your timezone, not necessarily mine

  $formatedDateTime =  $date->format('Y-m-d H:i:s');

  if($result) {
    $reportData = mysqli_fetch_array($result);
    if(!canUserDoThing($user, $reportData["role"])) {
      return "You lack permissions to run this report.";
    }
    $sql = $reportData["sql"];
    $form = $reportData["form"];
    $outputTemplate = gvfa("output_template", $reportData); 

    $decodedForm = "";
    $decodedFormToUse = "";
    $output = null;
    $outputs = [];
    if($form){
      $decodedForm = json_decode($form, true);
      if(!$decodedForm && $form!=""){
        $errors[] ="There was malformed JSON in the Form.</div>";
      } else if ($decodedForm){

        $postProcessing = gvfa("post_processing", $decodedForm);
        //var_dump($postProcessing);

        if(array_key_exists("output", $decodedForm)) {
          $output = $decodedForm["output"];
          if(is_array($output)){
            if(array_is_list($output)){
              $outputCount = 1;
              $outputs = [];
              foreach($output as $specificOutput){
                $outputName = gvfa("name", $specificOutput, $unfoundName . " " . $outputCount);
                if(array_search($outputName, $outputs) === false) { //makes sure if we have multiple outputs for different sqlcaptions, only displays the one kind
                  $outputCount++;
                  $outputs[] = $outputName;
                }
              }
            } else {
              $outputName = gvfa("name", $output, "graph");
              $outputs = [$outputName];
            }
          }
          //$decodedFormToUse = "";
          $decodedFormToUse = [];
        } else {
          $decodedFormToUse = $decodedForm;
        }
        if(array_key_exists("form", $decodedForm)){
          $decodedFormToUse = $decodedForm["form"];
        }
        if(array_key_exists("outputDefault", $decodedForm)){
          if($outputFormat == ""){
            $outputFormat = $decodedForm["outputDefault"];
          }
        }
      }
    } else {
      $decodedFormToUse = [];
    }
    if($outputFormat == ""){
      $outputFormat = "html";
    }
    if(count($errors) == 0 && $decodedFormToUse != "" && gvfw("action") == "fetch" || gvfw("action") == "rerun") {
      $out .= "<div class='listtitle'>Prepare to Run Report  '" . $reportData["name"] . "' " . $editButton . "</div>";
      if($historicDataObject  && $decodedFormToUse){
        $decodedFormToUse = copyValuesFromSourceToDest($decodedFormToUse, $historicDataObject);
      }
 
      $outputDropdownValues = ['web', 'CSV', 'SQL'];
      if($outputs){
        $outputDropdownValues = array_merge($outputDropdownValues, $outputs);
      }
      if($outputTemplate && trim($outputTemplate) != "") {
        array_push($outputDropdownValues, 'Output Template');
      }

      $decodedFormToUse[] =      [
        'label' => 'output format',
        'name' => 'output_format',
        'value' => $outputFormat,
        'type' => 'select',
        'values' => $outputDropdownValues
      ];


      $out .= genericForm($decodedFormToUse, "Run", "Running Report...");
      $out .= "<div class='listtitle'>Past Runs:</div>";
      $out .= previousReportRuns($user, $reportId);
    } else if (count($errors) > 0) {
      $out .= "<div class='genericformerror'>";
      foreach($errors as $error){
        $out .= $error . "<br/>";
      }
      $out .= "</div>";
    } else {
      $ran = true;
      $out = "<div class='listtitle'>Running Report  '" . $reportData["name"] . "' " . $editButton . " " . $reRunButton  . " " . "</div>";
      //gotta merge form values in here:
      $sql = tokenReplace($sql, $_POST);
      $sql = tokenReplace($sql, $user);
      if(strtolower($outputFormat) == "sql") {
        $out .= "<pre id='sql'>".  $sql . "</pre>";
        $out .= "\n<script>
            let sqlContent = document.getElementById('sql');
            if (sqlContent && typeof formatSQL === 'function') {
              try {
                sqlContent.textContent = formatSQL(sqlContent.textContent);
              } catch (err) {
                console.error(\"formatSQL error:\", err);
              }
            }
    
          </script>\n";
      } else {
        //die($sql);
        //delete from report_log where report_log_id=149;
        //echo $sql;
        $start = microtime(true);
        $individualSqlLines  = splitSqlCommandsWithComments($sql);
        $sqlLineCount = count($individualSqlLines);
        $zip = null;
        if($sqlLineCount > 1 && strtolower($outputFormat) == "csv") {
          $zip = new ZipArchive();
          $tmpZipFile = tempnam(sys_get_temp_dir(), 'zip');
          // Create the ZIP in a temp file
          if ($zip->open($tmpZipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
              die("Could not create zip archive");
          }
          $zipFile = 'multi_sheet_data.zip';
        }
        //var_dump($individualSqlLines);
        $multiOutOrdinal = 1;
        $multiRecordsetArray = [];
        foreach($individualSqlLines as $individualSqlLine) {
          $comment = $individualSqlLine["comment"];
          $reportResult = mysqli_query($conn, $individualSqlLine["sql"]);
          $error = mysqli_error($conn);
          $affectedRows = mysqli_affected_rows($conn);
          $count = 0;
          $rows = false;
          //echo $reportResult . "-" . $error  . "=" . $affectedRows;
          if($reportResult || $error || $affectedRows) {
            if($decodedFormToUse != "") {
              $decodedFormToUse = mergeValues($decodedFormToUse, $_POST);
            }
            if($error) {
              $rows = [["error" => $error]];
              $count = 0;
            } else if($affectedRows &&  $reportResult===true) {
              $rows = [["Affected records" => $affectedRows]];
              $count = count($rows);
            } else if($reportResult !== false  && $reportResult !== true){
              $rows = mysqli_fetch_all($reportResult, MYSQLI_ASSOC);
              $count = count($rows);
            }
            if($rows){
              if($postProcessing) {
                  foreach($rows as &$row) {
                    foreach($row as $key=>&$val) {
                      if(array_key_exists($key, $postProcessing)) {
                        try{
                          $function = tokenReplace($postProcessing[$key], $row) . ";";
                          //echo $function  . "<BR>";
                          eval('$value = ' . $function . ";");
                          $val = $value;
                        }
                        catch(Throwable  $err){
                                  //echo $err;

                        }
                      }
                    }
                  }
              }
              if(strtolower($outputFormat) == "csv") {
                $content = generateCsvContent($rows);
                if($zip) {
                  $zip->addFromString(str_replace(" ", "_", $comment) . ".csv", $content);
                } else {
                  download("", str_replace(" ", "_", $reportData["name"]) . ".csv", $content);
                  $url = "?table=report&report_id=" . $reportId . "&report_log_id=" . $reportLogId . "&action=fetch";
                  header("Location: " . $url);
                }
              } else if(strtolower($outputFormat) == "output template") {
                if($comment == ""  && $sqlLineCount == 1) {
                  $multiRecordsetArray["_"] = $rows;
                } else if($comment) {
                  $multiRecordsetArray[$comment] = $rows;
                } else if($sqlLineCount > 1) {
                  $multiRecordsetArray[$multiOutOrdinal - 1] = $rows;
                }
                //need to do the rest outside the loop
              } else {
                //$tableTools 
                //function genericTable($rows, $headerData = NULL, $toolsTemplate = NULL, $sql = null, $tableName = "", $primaryKeyName = "", $autoRefreshSql = null, $tableTools) { //aka genericList
                //echo "'" . $outputFormat . "'<BR>";

                $outputIfThereIsOne = getOutputIfThereIsOne($outputFormat, $output, $unfoundName, $comment);
                //var_dump($outputIfThereIsOne);
                if($comment != "") {
                  $data .= "<div class='issuesheader'>" . $comment . "</div>";
                }
                if($outputIfThereIsOne == null) {
                  $data .= genericTable($rows, null, null, null, "", "", null, "");
                } else {
                  $outputIfThereIsOne =  tokenReplace($outputIfThereIsOne, $_POST); //there could be tokens in the output config
                  $canvasId = "statsCanvas" . $multiOutOrdinal;
                  //$data .= "\n<script src = \"./tinycolor.js\"></script>\n";
                  $data .= "\n<script src=\"https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.7.0/chart.min.js\"></script>";
                  $data .= "\n<script src=\"https://cdn.jsdelivr.net/npm/chartjs-adapter-date-fns@2.0.0/dist/chartjs-adapter-date-fns.bundle.min.js\"></script>";
                  $data .= "\n<script>{let reportData = " . json_encode($rows) . ";\nlet reportOutput = " . json_encode($outputIfThereIsOne) . "\n;document.addEventListener('DOMContentLoaded', async () => {displayReport(" . $reportId . ",'" . $canvasId . "',reportData , reportOutput);});\n}</script>\n";
                  $data .= "\n<canvas id=\"" . $canvasId . "\" style='display:block;'></canvas>\n";
                  $data .= "\n<div id='visualizationCaption' style='padding:10px'></div>";
                }
              }
            }
          }
          $multiOutOrdinal++;
        }
        if(strtolower($outputFormat) == "output template") { //there is only one output template, so all the data from a multi-sql report needs to be handled here
          $content = renderTemplate($comment, $multiRecordsetArray, $outputTemplate);
          download("", str_replace(" ", "_", $reportData["name"]) . ".html", $content);
          $url = "?table=report&report_id=" . $reportId . "&report_log_id=" . $reportLogId . "&action=fetch";
          header("Location: " . $url);
        }
        $timeElapsedSecs = microtime(true) - $start;
         
        $reportLogSql = "INSERT INTO report_log (tenant_id, user_id, report_id, run, records_returned, runtime, `data`, `sql`) VALUES (" . intval($tenantId) . "," . intval($user["user_id"]) . "," . intval($reportId) . ",'" . $formatedDateTime . "'," . $count  . "," .  intval($timeElapsedSecs * 1000) . ",'" . mysqli_real_escape_string($conn, json_encode($decodedFormToUse)) . "','" . mysqli_real_escape_string($conn, $sql) . "');";
        $reportLogResult = mysqli_query($conn, $reportLogSql);
        if($zip) {
          $zip->close();
          //move this functionality to downloads()
          header('Content-Type: application/zip');
          header('Content-Disposition: attachment; filename="' . str_replace(" ", "_", $reportData["name"]) . '.zip"');
          header('Content-Length: ' . filesize($tmpZipFile));
          readfile($tmpZipFile);
          unlink($tmpZipFile);
          exit;
        }
        //echo $reportLogSql;
      }
    }
  }
  if($data == ""  && $ran && strtolower($outputFormat) != "sql"){
    $data = "No results";
  }
  $out .= $data;

  return $out;
}

/////////////////////////////////////////////////////////////
//template functions////////////////////////////////////////
///////////////////////////////////////////////////////////

/**
 * Fully recursive template renderer.
 * Preserves the behavior of your original renderTemplate().
 *
 * @param string $comment
 * @param array $dataSet
 * @param string $template
 * @param int|null $tenantId
 * @param array $stack Internal: used to prevent infinite recursion
 * @param array $config Generic configuration array for nested templates
 * @return string
 */
function renderTemplateRecursive($comment, $dataSet, $template, $tenantId = null, $stack = [], $config = []) {
    // Prevent infinite recursion
    if (in_array($template, $stack, true)) {
        return '[Recursive template detected]';
    }
    $stack[] = $template;

    // Expand <template token="..."/> tags recursively
    if (strpos($template, '<template token=') !== false) {
        $template = preg_replace_callback('/<template\s+token="([^"]+)"(?:\s*\/>|[^>]*>)/', function($matches) use ($tenantId, $stack, $config) {
            $token = $matches[1];

            // Fetch template by token
            $templateRecord = fetchTemplateByToken($token, $tenantId);
            if (!$templateRecord) {
                return ''; // missing template
            }

            // Render nested template with the same config
            return renderTemplateRecursive('_', $config, $templateRecord['content'], $tenantId, $stack, $config);
        }, $template);
    }

    // Call the original renderTemplate to handle loops, conditionals, variables
    return renderTemplate($comment, $dataSet, $template);
}

/**
 * Fetch a template by token from the database
 *
 * @param string $token
 * @param int|null $tenantId
 * @return array|null
 */
function fetchTemplateByToken($token, $tenantId = null) {
    global $conn;
    $sql = "SELECT * FROM code_template WHERE token = '" . mysqli_real_escape_string($conn, $token) . "' AND enabled = 1";
    if ($tenantId !== null) {
        $sql .= " AND tenant_id = " . intval($tenantId);
    }
    $sql .= " LIMIT 1";
    
    $result = mysqli_query($conn, $sql);
    if($result){
      $records = $result->fetch_assoc();
      if(count($records) > 0) {
        $record = $records[0];
        return $record;
      }
    }
}

function renderTemplate($comment, $dataSet, $template) {
    if (isset($dataSet[0]) && is_array($dataSet[0])) {
        $dataSet = [$comment === "" ? '_' : $comment => $dataSet];
    }

    // Evaluate each loop
    while (preg_match('/{{#each (\w+)}}(.*?){{\/each}}/s', $template)) {
        $template = preg_replace_callback('/{{#each (\w+)}}(.*?){{\/each}}/s', function ($matches) use ($dataSet) {
            $setName = $matches[1];
            $loopContent = $matches[2];
            $output = '';

            if (!isset($dataSet[$setName]) || !is_array($dataSet[$setName])) {
                return '';
            }

            foreach ($dataSet[$setName] as $row) {
                $output .= preg_replace_callback('/{{([\w.]+(?:\s*\|\|\s*[^{}]+)?)}}/', function ($m) use ($row) {
                    return resolveTemplateVar($m[1], $row);
                }, $loopContent);
            }

            return $output;
        }, $template);
    }

    // Evaluate conditionals: {{#if path}}...{{/if}}
    $template = preg_replace_callback('/{{#if ([^}]+)}}(.*?){{\/if}}/s', function ($m) use ($dataSet) {
        $value = resolveTemplateVar($m[1], $dataSet, false);
        return $value ? $m[2] : '';
    }, $template);

    // Final variable replacements outside loops
    $template = preg_replace_callback('/{{([\w.]+(?:\s*\|\|\s*[^{}]+)?)}}/', function ($m) use ($dataSet) {
        return resolveTemplateVar($m[1], $dataSet);
    }, $template);

    return $template;
}

function resolveTemplateVar($expression, $scope, $escape = true) {
    $parts = explode('||', $expression, 2);
    $path = trim($parts[0]);
    $fallback = isset($parts[1]) ? trim($parts[1], " '\"\t") : '';

    $segments = explode('.', $path);
    $value = $scope;

    foreach ($segments as $segment) {
        if (is_array($value)) {
            $key = ctype_digit($segment) ? (int)$segment : $segment;
            if (!array_key_exists($key, $value)) {
                $value = null;
                break;
            }
            $value = $value[$key];
        } else {
            $value = null;
            break;
        }
    }

    $result = ($value !== null && $value !== '') ? $value : $fallback;
    return $escape ? htmlspecialchars($result, ENT_QUOTES) : $result;
}

function timeAgoMillis($diffInMillis, $suffix = " ago") {
  if(is_null($diffInMillis) || !is_numeric($diffInMillis)) {
    return "not found";
  }
  $diffInSeconds = $diffInMillis / 1000;
    $seconds = $diffInSeconds % 60;
    $minutes = intdiv($diffInSeconds, 60) % 60;
    $hours   = intdiv($diffInSeconds, 3600) % 24;
    $days    = intdiv($diffInSeconds, 86400);

    if ($days > 0) {
        return $days . ($days === 1 ? " day" : " days" . $suffix);
    }
    if ($hours > 0) {
        return $hours . ($hours === 1 ? " hour" : " hours" . $suffix);
    }
    if ($minutes > 0) {
        return $minutes . ($minutes === 1 ? " minute" : " minutes" . $suffix);
    }
    return $seconds . ($seconds === 1 ? " second" : " seconds" . $suffix);
}

function timeAgo($sqlDateTime, $compareTo = null) {
  global $timezone;
  // Set the timezone
  $timezone = $timezone ?? 'UTC';
  $timezoneObject = new DateTimeZone($timezone);

  // Convert input dates to DateTime objects with the specified timezone
  $past = new DateTime($sqlDateTime, $timezoneObject);
  $compareTo = $compareTo ? new DateTime($compareTo, $timezoneObject) : new DateTime('now', $timezoneObject);

  // Calculate the time difference in seconds
  $diffInSeconds = max(0, $compareTo->getTimestamp() - $past->getTimestamp());
  
  $seconds = $diffInSeconds % 60;
  $minutes = floor($diffInSeconds / 60) % 60;
  $hours = floor($diffInSeconds / 3600) % 24;
  $days = floor($diffInSeconds / 86400);

  if ($days > 0) {
      return $days === 1 ? '1 day ago' : "$days days ago";
  }
  if ($hours > 0) {
      return $hours === 1 ? '1 hour ago' : "$hours hours ago";
  }
  if ($minutes > 0) {
      return $minutes === 1 ? '1 minute ago' : "$minutes minutes ago";
  }
  return $seconds === 1 ? '1 second ago' : "$seconds seconds ago";
}


function getOutputIfThereIsOne($outputFormat, $output, $unfoundName = "custom", $sqlComment = "") {
  $outputCount = 1;
  if(is_array($output)){
    if(array_is_list($output)){
      foreach($output as $specificOutput){
        $outputName = gvfa("name", $specificOutput, $unfoundName . " " . $outputCount);
        $thisSqlComment = gvfa("sqlComment", $specificOutput);
        $outputCount++;
        if($outputFormat == $outputName  && ($sqlComment == ""  || $sqlComment == $thisSqlComment)){
          return $specificOutput;
        }
      }
    } else {
      $outputName = gvfa("name", $output, $unfoundName);
      $thisSqlComment = gvfa("sqlComment", $specificOutput);
      if($outputFormat == $outputName  && ($sqlComment == ""  || $sqlComment == $thisSqlComment)){
        return $output;
      }
    }
  }
  return null;
}

if (!function_exists('array_is_list')) {
  function array_is_list(array $arr)
  {
      if ($arr === []) {
          return true;
      }
      return array_keys($arr) === range(0, count($arr) - 1);
  }
}

function replaceCharacterWithinQuotes($str, $char, $repl) {
  if ( strpos( $str, $char ) === false ) return $str ;

  $placeholder = chr(7) ;
  $inSingleQuote = false ;
  $inDoubleQuotes = false ;
  $inBackQuotes = false ;
  for ($p = 0 ; $p < strlen($str) ; $p++ ) {
      switch ( $str[$p] ) {
          case "'": if ( ! $inDoubleQuotes && ! $inBackquotes ) $inSingleQuote = ! $inSingleQuote ; break ;
          case '"': if ( ! $inSingleQuote && ! $inBackquotes ) $inDoubleQuotes = ! $inDoubleQuotes ; break ;
          case '`': if ( ! $inSingleQuote && ! $inDoubleQuotes ) $inBackquotes  = ! $inBackquotes ; break ;
          case '\\': $p++ ; break ;
          case $char: if ( $inSingleQuote || $inDoubleQuotes || $inBackQuotes) $str[$p] = $placeholder ; break ;
      }
  }
  return str_replace($placeholder, $repl, $str) ;
}

function getJsonErrorMessage($errorCode) {
  switch ($errorCode) {
      case JSON_ERROR_NONE:
          return;
      case JSON_ERROR_DEPTH:
          return 'Maximum stack depth exceeded';
      case JSON_ERROR_STATE_MISMATCH:
          return 'Underflow or the modes mismatch';
      case JSON_ERROR_CTRL_CHAR:
          return 'Unexpected control character found';
      case JSON_ERROR_SYNTAX:
          return 'Syntax error, malformed JSON';
      case JSON_ERROR_UTF8:
          return 'Malformed UTF-8 characters, possibly incorrectly encoded';
      case JSON_ERROR_RECURSION:
          return 'One or more recursive references in the value to be encoded';
      case JSON_ERROR_INF_OR_NAN:
          return 'One or more NAN or INF values in the value to be encoded';
      case JSON_ERROR_UNSUPPORTED_TYPE:
          return 'A value of a type that cannot be encoded was given';
      case JSON_ERROR_INVALID_PROPERTY_NAME:
          return 'A property name that cannot be encoded was given';
      case JSON_ERROR_UTF16:
          return 'Malformed UTF-16 characters, possibly incorrectly encoded';
      default:
          return 'Unknown error';
  }
}

function stripCommentsForMySQL($sql) {
    // Remove /*  */ blocks
    $sql = preg_replace('@/\*.*?\*/@s', ' ', $sql);
    // Remove --  and #  to end of line
    $sql = preg_replace('/(--.*?$|#[^\n\r]*?$)/m', ' ', $sql);
    return trim($sql);
}


function checkMySqlSyntax($query) {
    global $conn;
    $errors = [];
    $statements = splitSqlCommands($query);

    foreach ($statements as $stmt) {
        // Skip empty or SET @var=...; style statements
        $stmt = stripCommentsForMySQL($stmt);
        if (preg_match('/^\s*SET\s+\@/i', $stmt)) {
            continue;
        }

        // Only EXPLAIN statements that allow it
        if (preg_match('/^\s*(SELECT|INSERT|UPDATE|DELETE|REPLACE)\b/i', $stmt)) {
            $sqlToCheck = "EXPLAIN $stmt";
        } else {
            $sqlToCheck = $stmt; // Don't add EXPLAIN
        }

        try {
            $result = $conn->query($sqlToCheck);
            if (!$result) {
                $errors[] = mysqli_error($conn);
            }
        } catch (Exception $e) {
            $errors[] = $e->getMessage();
        }
    }

    return ['errors' => array_filter($errors)];
}


function xxxxcheckMySqlSyntax($query) {
  global $conn;
  $errors = [];

  if (trim($query)) {
      // Replace characters within string literals that may mess up the process
      $query = replaceCharacterWithinQuotes($query, '#', '%');
      $query = replaceCharacterWithinQuotes($query, ';', ':');

      // Prepare the query to make a valid EXPLAIN query
      // Remove comments # comment ; or # comment newline
      // Remove SET @var=val;
      // Remove empty statements
      // Remove last ;
      // Put EXPLAIN in front of every MySQL statement (separated by ;)
      $query = "EXPLAIN " .
          preg_replace(
              [
                  "/#[^\n\r;]*([\n\r;]|$)/",
                  "/[Ss][Ee][Tt]\s+\@[A-Za-z0-9_]+\s*:?=\s*[^;]+(;|$)/",
                  "/;\s*;/",
                  "/;\s*$/",
                  "/;/"
              ],
              [
                  "",
                  "",
                  ";",
                  "",
                  "; EXPLAIN "
              ],
              $query
          );

      foreach (explode(';', $query) as $q) {
          if (trim($q)) {
              try {
                  $result = $conn->query($q);
                  if (!$result) {
                    $error =  mysqli_error($conn);
                    //echo "one" . $error;
                    $errors[] = $error;
                  }
              } catch (Exception $e) {
                echo "two";
                  $errors[] = $e->getMessage();
              }
          }
      }
  }
  $errors = array_filter($errors);
  //var_dump($errors);
  //$errors = array_filter($errors);
  return ["errors"=>$errors];  
}

function checkJsonSyntax($json) {
  // Decode the JSON string
  if(trim($json) == "") {
    $error = "";
  } else {
    json_decode($json);
    // Check for JSON parsing errors
    $lastError = json_last_error();
    if($lastError == 0) {
      $error = "";
    } else {
      $error = getJsonErrorMessage(json_last_error());
    }
  }
  return ["errors"=>$error];  
}


function readMemoryCache($key, $persistTimeInMinutes = 10) {
  $time = apcu_fetch($key . "_time");
  $value = apcu_fetch($key . "_value");
  if(round(abs(time() - $time) / 60,2) <= $persistTimeInMinutes) {
    return $value;
  } else {
    return null;
  }
}


function specialEscape($str, $doNotActuallyDoIt){
  if($doNotActuallyDoIt){
    return $str;
  }
  return htmlspecialchars($str);
}

function writeMemoryCache($key, $value) {
  apcu_store($key . "_time", time());
  apcu_store($key . "_value", $value);
}

function normalizePostData() {
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $json = json_decode($raw, true);
        if (is_array($json)) {
            $_POST = $json;
        }
    }
}

function findRecordIndexByKey($schema, $field, $value) {
    foreach ($schema as $i => $row) {
        if ($row[$field] === $value) {
            return $i;
        }
    }
    return null;
}

function findRecordByKey($records, $keyName, $value) {
  foreach ($records as $record) {
      if ($record[$keyName] === $value) {
          return $record;
      }
  }
  return null;
}

function defaultFailDown($first, $second="", $third="", $fourth=""){
  if($first){
    return $first;
  }
  if($second){
    return $second;
  }
  if($third){
    return $third;
  }
  if($fourth){
    return $fourth;
  }
}

function arrayDefaultFailDown($array, $index, $second="", $third="", $fourth=""){
  $value = "";
  if(count($array) > $index || array_key_exists($index, $array)){
    $value = $array[$index];
  }
  if($value){
    return $value;
  }
  if($second){
    return $second;
  }
  if($third){
    return $third;
  }
  if($fourth){
    return $fourth;
  }
}

function emptyIfNull($in){
  if($in == "null") {
    return "";
  }
  return $in;
}

function checkPhpFunctionCallIsBogus($str){
  $str = trim($str);
  $str = str_replace([" ", "\t", "\n", "\r", "\0", "\x0B"], "", $str);
  $pattern = '/\(\s*,|,\s*\)/';
  return preg_match($pattern, $str) === 1;
}

function removeDelimiters($str, $replacement = "_", $delimiters = "|*!") {
  // Replace all delimiters with an empty string
  $str = str_replace(str_split($delimiters), $replacement, $str);
  return $str;
}


function userDisplayText($user) {
  if($user["full_name"]) {
    return $user["full_name"];
  }
  return $user["email"];
}

function hexDump(string $data, int $bytesPerLine = 16): string {
    $out = '';
    $len = strlen($data);
    for ($i = 0; $i < $len; $i += $bytesPerLine) {
        $chunk = substr($data, $i, $bytesPerLine);
        $hex = '';
        $ascii = '';

        for ($j = 0, $cl = strlen($chunk); $j < $cl; $j++) {
            $byte = ord($chunk[$j]);
            $hex   .= sprintf('%02X ', $byte);
            $ascii .= ($byte >= 32 && $byte <= 126) ? chr($byte) : '.';
        }
        $out .= sprintf(
            "%08X  %-48s |%s|\n",
            $i,
            $hex,
            $ascii
        );
    }
    return $out;
}

// For the web-based shell:
function runBackendCommand($command, $timeout = 30) {
    if (session_status() != PHP_SESSION_ACTIVE) {
        session_start();
    }
    // Initialize working directory.
    if (empty($_SESSION["shell_directory"])) {
        $_SESSION["shell_directory"] = getcwd();
    }
    $directory = $_SESSION["shell_directory"];
    // Run command and then report the resulting directory.
    $command = "export TERM=xterm-256color;export CLICOLOR_FORCE=1;export FORCE_COLOR=1; cd " . escapeshellarg($directory) .
               " && { " . trim($command) . "; } ; " .
               "echo; echo '__CURRENT_DIRECTORY__' ; pwd";

    $descriptors = array(
        0 => array("pipe", "r"),
        1 => array("pipe", "w"),
        2 => array("pipe", "w")
    );
    /*
    $process = proc_open(
      array("/usr/bin/script", "-q", "-c", "/bin/bash -c " .
          escapeshellarg($command), "/dev/null"),
      $descriptors,
      $pipes
    );
    */
    $process = proc_open(
        array("/bin/bash", "-c", trim($command)),
        $descriptors,
        $pipes
    );


    if (!is_resource($process)) {
        return array(
            "stdout" => "",
            "stderr" => "Unable to start process",
            "exit_code" => -1,
            "timed_out" => false
        );
    }

    fclose($pipes[0]);

    stream_set_blocking($pipes[1], false);
    stream_set_blocking($pipes[2], false);

    $stdout = "";
    $stderr = "";
    $timedOut = false;
    $exitCode = -1;
    $start = microtime(true);

    while (true) {
        $status = proc_get_status($process);

        if (!$status["running"]) {
            $exitCode = $status["exitcode"];
        }

        $read = array();

        if (!feof($pipes[1])) $read[] = $pipes[1];
        if (!feof($pipes[2])) $read[] = $pipes[2];

        if (count($read)) {
            $write = null;
            $except = null;

            @stream_select($read, $write, $except, 0, 100000);

            foreach ($read as $stream) {
                $data = fread($stream, 8192);

                if ($stream === $pipes[1]) {
                    $stdout .= $data;
                } else {
                    $stderr .= $data;
                }
            }
        }

        if (!$status["running"] &&
            feof($pipes[1]) &&
            feof($pipes[2])) {
            break;
        }

        if (microtime(true) - $start > $timeout) {
            $timedOut = true;
            proc_terminate($process);
            break;
        }
    }

    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($process);

    // Extract the new working directory.
    if (!$timedOut &&
        preg_match('/\n__CURRENT_DIRECTORY__\n(.*?)(?:\n|$)/s',
                   $stdout, $matches)) {

        $_SESSION["shell_directory"] = trim($matches[1]);

        $stdout = preg_replace(
            '/\n__CURRENT_DIRECTORY__\n.*$/s',
            '',
            $stdout
        );
    }

    return array(
        "stdout" => ansiToHtml($stdout),
        "stderr" => ansiToHtml($stderr),
        "exit_code" => $exitCode,
        "timed_out" => $timedOut,
        "directory" => $_SESSION["shell_directory"]
    );
}
 
function ansiToHtml($text) {
    return $text;
    $colors = array(
        30 => '#000000',
        31 => '#cc0000',
        32 => '#00aa00',
        33 => '#aa8800',
        34 => '#0000cc',
        35 => '#aa00aa',
        36 => '#00aaaa',
        37 => '#cccccc',
        90 => '#666666',
        91 => '#ff4444',
        92 => '#44cc44',
        93 => '#ffff44',
        94 => '#4488ff',
        95 => '#ff44ff',
        96 => '#44ffff',
        97 => '#ffffff'
    );

    $output = "";
    $style = array();

    // Match ANSI SGR sequences.
    $text = preg_replace_callback(
        '/\x1B\[([0-9;]*)m/',
        function($matches) use (&$output, &$style, $colors) {

            $output .= '</span>';

            $codes = $matches[1] === ""
                ? array(0)
                : explode(';', $matches[1]);

            foreach ($codes as $code) {

                $code = (int)$code;

                if ($code == 0) {
                    $style = array();
                }
                elseif ($code == 1) {
                    $style['font-weight'] = 'bold';
                }
                elseif ($code == 4) {
                    $style['text-decoration'] = 'underline';
                }
                elseif ($code == 22) {
                    unset($style['font-weight']);
                }
                elseif ($code == 24) {
                    unset($style['text-decoration']);
                }
                elseif ($code >= 30 && $code <= 37 ||
                        $code >= 90 && $code <= 97) {
                    if (isset($colors[$code])) {
                        $style['color'] = $colors[$code];
                    }
                }
                elseif ($code == 39) {
                    unset($style['color']);
                }
                elseif ($code >= 40 && $code <= 47) {
                    $style['background-color'] =
                        $colors[$code - 10];
                }
                elseif ($code >= 100 && $code <= 107) {
                    $style['background-color'] =
                        $colors[$code - 10];
                }
                elseif ($code == 49) {
                    unset($style['background-color']);
                }
            }

            $css = "";

            foreach ($style as $property => $value) {
                $css .= $property . ':' . $value . ';';
            }

            return '<span style="' . $css . '">';
        },
        $text
    );
    // Close the final span.
    $output .= $text . '</span>';
    return $output;
}