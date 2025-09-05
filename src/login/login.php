<?php
session_start();

include("../../config/php/connection.php");

$file = file_get_contents('php://input');
// Abrufen der JSON-Daten aus der Anfrage
$data = json_decode($file, true);

$userExist = false;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($data['username'] ?? ''); // Leerzeichen entfernen, Default leer
    $email = trim($data['email'] ?? ''); // Leerzeichen entfernen
    $password = $data['password'] ?? ''; // Leerzeichen entfernen, Default leer
    $remember = $data['remember'] ?? false; // Boolean konvertieren

    // if (!filter_var($username, FILTER_VALIDATE_EMAIL)) {
    //     echo "Ungültige Email-Adresse.";
    //     exit();
    // }

    // if (strlen($password) < 4) {
    //     echo "Passwort muss mindestens 4 Zeichen haben.";
    //     exit();
    // }
    $sql = "SELECT * FROM user_login";

    $result = sqlsrv_query($conn, $sql);
    if ($result === false) {
        die(print_r(sqlsrv_errors(), true));
    }

    while ($row = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC)) {
        if (isset($row['username']) && isset($row['password'])) {
            if ($row['username'] == $username && password_verify($password, $row['password']) && $row['is_active'] == 1) {
                $userExist = true;
                $userID = $row['id'];
                $rememberMeDB = $row['remember_me'];
                break; // Benutzer gefunden, Schleife beenden
            }
        }
    }

    if($userExist && $rememberMeDB != $remember){
        $updateSQL = "UPDATE user_login SET remember_me = ? WHERE username = ?";
        $params = array($remember, $username);
        $stmt = sqlsrv_query($conn, $updateSQL, $params);
        if ($stmt === false) {
            die(print_r(sqlsrv_errors(), true));
        }
        sqlsrv_free_stmt($stmt);
    }

    if ($userExist == true) {
        $_SESSION['remember'] = $remember;
        $_SESSION['username'] = $username;
        $_SESSION['user_id'] = $userID;
        echo json_encode($userExist);
        exit();
    } else {
        echo json_encode($userExist);
    }

}
