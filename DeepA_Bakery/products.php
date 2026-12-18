<?php
include 'includes/header.php';
include 'includes/db.php';
session_start();

$result = $conn->query("SELECT * FROM products");

echo "<h2>Our Menu</h2><div class='menu-list'>";
while($row = $result->fetch_assoc()){
    echo "<div class='menu-item'>";
    echo "<img src='assets/images/".$row['image']."' class='menu-image'>";
    echo "<h3>".$row['name']."</h3>";
    echo "<p>".$row['description']."</p>";
    echo "<p>₹".$row['price']."</p>";

    // Add to Cart Form
    echo "<form method='post' action='cart.php'>";
    echo "<input type='hidden' name='product_id' value='".$row['id']."'>";
    echo "<input type='hidden' name='quantity' value='1'>";
    echo "<button type='submit' name='add_to_cart' class='btn'>Add to Cart</button>";
    echo "</form>";

    // Buy Now Link
    echo "<a href='checkout.php?product_id=".$row['id']."' class='btn buy-now'>Buy Now</a>";

    echo "</div>";
}
echo "</div>";

include 'includes/footer.php';
?>
