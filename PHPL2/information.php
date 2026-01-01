<?php
$conn = new mysqli("localhost", "root", "", "db");

$name = "";
$email = "";

$sql = "INSERT INTO users (name, email) VALUES ('$name', '$email')";

if ($conn->query($sql) === TRUE) {
    echo "Données enregistrées !";
} else {
    echo "Erreur: " . $conn->error;
}

$conn->close();
?>
<?php
$conn = new mysqli("localhost", "root", "", "mydb");

$sql = "SELECT * FROM users";
$result = $conn->query($sql);

while($row = $result->fetch_assoc()) {
    echo "ID: " . $row["id"] . 
         " - Nom: " . $row["name"] . 
         " - Email: " . $row["email"] . "<br>";
}

$conn->close();
?>