<?php
require_once __DIR__ . "/db.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id']);
    $field = $_POST['field'];
    $value = $_POST['value'];

    // Säkerställ att fältet är tillåtet
    $allowed = ['brand','name','price','stock','category'];
    if(!in_array($field, $allowed)) exit('Fält ej tillåtet');

    if ($field == 'price') $value = floatval($value);
    if ($field == 'stock') $value = intval($value);
    $value = $conn->real_escape_string($value);

    $conn->query("UPDATE inventory SET $field='$value' WHERE id=$id");
    echo "Uppdaterad";
}
