<?php
session_start();
include 'connection/config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $FullName = $_POST['FullName'];
    $Birthdate = $_POST['Birthdate'] ?? NULL;
    $PhoneNumber = $_POST['PhoneNumber'] ?? NULL;
    $OtherPhoneNumber = $_POST['OtherPhoneNumber'] ?? NULL;
    $NationalID = $_POST['NationalID'] ?? NULL;
    $Email = $_POST['Email'] ?? NULL;
    $Company = $_POST['Company'] ?? NULL;
    $RefNo = $_POST['RefNo'] ?? NULL;
    $Notes = $_POST['Notes'] ?? NULL;

    $sql = "INSERT INTO clients (FullName, Birthdate, PhoneNumber, OtherPhoneNumber, NationalID, Email, Company, RefNo, Notes)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssssssss", $FullName, $Birthdate, $PhoneNumber, $OtherPhoneNumber, $NationalID, $Email, $Company, $RefNo, $Notes);

    if ($stmt->execute()) {
 
        header("Location: add_client.php?success=1");
        exit;
    } else {
        echo "❌ Error: " . $conn->error;
    }
}
?>
