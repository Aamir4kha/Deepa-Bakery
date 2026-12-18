
<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/contact_messages.php';

if (!empty($_SESSION['user_id'])) {
    $seenStmt = $conn->prepare('UPDATE users SET last_seen_at = NOW() WHERE id = ?');
    $seenStmt->bind_param('i', $_SESSION['user_id']);
    $seenStmt->execute();
    $seenStmt->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_contact_message'])) {
    $contactName = trim($_POST['contact_name'] ?? '');
    $contactEmail = trim($_POST['contact_email'] ?? '');
    $contactMessage = trim($_POST['contact_message'] ?? '');

    if ($contactName === '' || $contactMessage === '' || !filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['contact_flash'] = ['type' => 'error', 'text' => 'Please enter your name, a valid email and message.'];
    } else {
        ensureContactMessagesTable($conn);
        $stmt = $conn->prepare('INSERT INTO contact_messages (name, email, message) VALUES (?, ?, ?)');
        $stmt->bind_param('sss', $contactName, $contactEmail, $contactMessage);
        if ($stmt->execute()) {
            $_SESSION['contact_flash'] = ['type' => 'success', 'text' => 'Thank you! Your message has been sent.'];
        } else {
            $_SESSION['contact_flash'] = ['type' => 'error', 'text' => 'Message could not be sent. Please try again.'];
        }
        $stmt->close();
    }
    header('Location: home6.php#contact');
    exit();
}

$cartCount = array_sum($_SESSION['cart'] ?? []);
if (!empty($_SESSION['user_id'])) {
    $cartCountStmt = $conn->prepare('SELECT COALESCE(SUM(quantity), 0) AS total FROM cart WHERE id = ?');
    $cartCountStmt->bind_param('i', $_SESSION['user_id']);
    $cartCountStmt->execute();
    $cartCount = (int) ($cartCountStmt->get_result()->fetch_assoc()['total'] ?? 0);
    $cartCountStmt->close();
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>home page</title>
    <!--Linking font icons-->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <!--Linking Swiper CSS-->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@12/swiper-bundle.min.css"/>
    <link rel="stylesheet" href="home8.css">
    <style>.quantity-picker{align-items:center;display:flex;gap:10px;justify-content:center;margin:14px 0 4px}.quantity-picker button{background:#fff3e7;border:1px solid #d2691e;border-radius:50%;color:#8c3c14;cursor:pointer;font-size:20px;height:32px;line-height:1;width:32px}.quantity-picker input{border:1px solid #d8b49a;border-radius:5px;font-weight:bold;padding:7px;text-align:center;width:54px}.menu-item .selected-price{color:#8c3c14;font-size:18px;font-weight:bold;margin:10px 0}.cart-message{color:#167343;display:block;font-size:13px;min-height:18px}.available-stock{color:#167343;font-weight:bold}.not-available{background:#ffe7e1;border-radius:6px;color:#a43124;font-weight:bold;margin:14px auto;padding:9px;width:max-content}</style>
</head>
<body>
    <!--Header/ navbar-->
    <header>
        <nav class="navbar section-content">
            <a href="#" class="nav-logo">
                <h2 class="logo-text">🎂 DipA Bakery</h2>
            </a>
            <ul class="nav-menu">
                <button id="menu-close-button" class="fas fa-times"></button>
                <li class="nav-item">
                    <a href="#" class="nav-link">Home</a>
                </li>
                <li class="nav-item">
                    <a href="#about" class="nav-link">About</a>
                </li>
                <li class="nav-item">
                    <a href="#menu" class="nav-link">Menu</a>
                </li>
                <li class="nav-item">
                    <a href="#testimonials" class="nav-link">Testimonials</a>
                </li>
                <li class="nav-item">
                    <a href="#gallery" class="nav-link">Gallery</a>
                </li>
                <li class="nav-item">
                    <a href="#contact" class="nav-link">Contact</a>
                </li>
               <li class="nav-item">
                    <?php if(isset($_SESSION['username'])): ?>
                     <a href="account.php" class="nav-link">Account</a>
                     <?php else: ?>
                     <a href="login1.php" class="nav-link">Login</a>
                     <?php endif; ?>
                </li>
                <li class="nav-item cart-icon">
    <a href="cart.php" class="nav-link">
        <i class="fas fa-shopping-cart"></i>
        <span class="cart-count" id="cart-count" <?= $cartCount === 0 ? 'hidden' : '' ?>><?= $cartCount ?></span>
    </a>
</li>

            </ul>
            <button id="menu-open-button" class="fas fa-bars"></button>
        </nav>
    </header>

    <main>
        <section class="hero-section">
            <div class="section-content">
                <div class="hero-details">
                    <h2 class="title">Best Cake</h2>
                    <h3 class="subtitle">Make your Birthday-party,Aniversary and fuction with Cake</h3>
                    <p class="description">Welcome to our shop, try with one bite</p>
                    <div class="buttons">
                        <a href="checkout.php?product_id=1&qty=1" class="button order-now">Order Now</a>
                        <a href="#contact" class="button contact-us">Contact Us</a>
                    </div>
                </div>
                <!-- cake swipe -->
                <div class="swiper hero-image-wrapper">
      <div class="swiper-wrapper">
        <div class="swiper-slide">
          <img src="live_back/pngegg (6).png" alt="Hero" class="hero-image">
        </div>
      </div>

      <!-- Pagination + Arrows (optional) -->
      <div class="swiper-pagination"></div>
      <div class="swiper-button-prev"></div>
      <div class="swiper-button-next"></div>
                </div>
            </div>
        </section>
        <!--About as section-->
        <section id="about">
            <div class="about-section">
            <div class="section-content">
                <div class="about-image-wrapper">
                    <img src="live_back/aboutas.jpeg" alt="About" class="about-image">
                </div>
                    <div class="about-details">
                        <h2 class="section-title">About Us</h2>
                        <p class="text">A cake is a sweet and versatile dessert that brings joy to many celebrations, such as birthdays, weddings, and holidays. The process of making a cake typically begins with gathering essential ingredients like flour, sugar, eggs, butter, and baking powder, which are combined to form a smooth batter. Wet ingredients such as eggs and milk are mixed separately from dry ingredients before being blended together to ensure a light and fluffy texture. The batter is then poured into a greased baking pan and baked in a preheated oven until it is golden brown and fully cooked, often tested by inserting a toothpick into the center to check for doneness</p>
                        <div class="social-link-list">
                            <a href="#" class="social-link"><i class="fa-brands fa-facebook"></i></a>
                            <a href="#" class="social-link"><i class="fa-brands fa-instagram"></i></a>
                            <a href="#" class="social-link"><i class="fa-brands fa-twitter"></i></a>
                        </div>
                    </div>
            </div>
            </div>
        </section>
        <!--Menu section-->
      <section id="menu">
    <div class="menu-section">
        <h2 class="section-title">Our Menu</h2>
        <div class="section-content">
            <ul class="menu-list">
                <?php
                require_once 'includes/db.php'; // connection file

                // Fetch products from database
                $result = $conn->query("SELECT product_id, name, description, price, stock_quantity, image FROM products ORDER BY created_at DESC");

                if($result->num_rows > 0){
                    while($p = $result->fetch_assoc()){
                        echo "<li class='menu-item'>";
                        echo "<img src='".$p['image']."' alt='".$p['name']."' class='menu-image'>";
                        echo "<h3 class='name'>".$p['name']."</h3>";
                        echo "<p class='text'>".$p['description']."</p>";
                        $available = (int) $p['stock_quantity'];
                        echo "<p class='price'>Price per cake: ₹".$p['price']."</p>";
                        if ($available < 1) { echo "<p class='not-available'>Not Available</p>"; }
                        else {
                            echo "<small class='available-stock'>Only $available available</small>";
                            echo "<form class='add-cart-form' data-price='".(float)$p['price']."' data-max='$available'><input type='hidden' name='add_to_cart' value='1'><input type='hidden' name='product_id' value='".$p['product_id']."'>";
                            echo "<div class='quantity-picker'><button type='button' class='quantity-minus' aria-label='Decrease quantity'>−</button><input class='quantity-input' name='quantity' type='number' value='1' min='1' max='$available' inputmode='numeric'><button type='button' class='quantity-plus' aria-label='Increase quantity'>+</button></div>";
                            echo "<p class='selected-price'>Total: ₹<span class='selected-total'>".number_format((float)$p['price'], 2)."</span></p><button type='submit' name='add_to_cart' class='btn'>Add to Cart</button><small class='cart-message' aria-live='polite'></small></form>";
                            echo "<a href='checkout.php?product_id=".$p['product_id']."&qty=1' class='btn buy-now buy-now-link'>Buy Now</a>";
                        }

                        echo "</li>";
                    }
                } else {
                    echo "<p>No products available.</p>";
                }
                ?>
            </ul>
        </div>
    </div>  
</section>


        <!--Testimonials section-->   
        <section class="testimonials-section" id="testimonials">
            <h2 class="section-title">Testimonials</h2>
            <div class="section-content">
                <div class="slider-container swiper">
                    <div class="slider-wrapper">
                        <ul class="testimonials-list swiper-wrapper">
                            <li class="testimonials swiper-slide">
                                <img src="testimonialimage/aamir.jpeg" alt="user" class="user-image">
                                <h3 class="name">Pathan aamir</h3>
                                <i class="feedback">"Love the cake.perfectly balanced and rich.Will order again!"</i>
                            </li>
                             <li class="testimonials swiper-slide">
                                <img src="testimonialimage/deep.jpeg" alt="user" class="user-image">
                                <h3 class="name">Nakum deep</h3>
                                <i class="feedback">"Great espresso blend! Smooth and bold flavor. Fast shipping too!"</i>
                            </li>
                             <li class="testimonials swiper-slide">
                                <img src="testimonialimage/zainsaifi.jpg" alt="user" class="user-image">
                                <h3 class="name">Zain Saifi</h3>
                                <i class="feedback">"Excellent quality! Fresh and delicious!.Highly recommended!"</i>
                            </li>
                             <li class="testimonials swiper-slide">
                                <img src="testimonialimage/dilraj.jpg" alt="user" class="user-image">
                                <h3 class="name">Dilraj Singh</h3>
                                <i class="feedback">"Excellent quality! Fresh and delicious!.Highly recommended!"</i>
                            </li>
                             <li class="testimonials swiper-slide">
                                <img src="testimonialimage/aashish.jpeg" alt="user" class="user-image">
                                <h3 class="name">Aashish</h3>
                                <i class="feedback">"Excellent quality! Fresh and delicious!.Highly recommended!"</i>
                            </li>
                        </ul>
                        <div class="swiper-pagination"></div>
                         <!-- If we need navigation buttons -->
                        <div class="swiper-button-prev"></div>
                        <div class="swiper-button-next"></div>

                    </div>
                </div>
            </div>
        </section>

        <!--Gallery section-->
        <section class="gallery-section" id="gallery">
            <h2 class="section-title">Gallery</h2>
            <div class="section-content">
                <ul class="gallery-list">
                    <li class="gallery-item">
                        <img src="gallary/gallary1.jpeg" alt="gallery" class="gallery-image">
                        <div class="gallery-overlay">
                        <h3 class="overlay-title">Garlic Bread</h3>
                        <p class="overlay-text"> Crispy golden slices infused with garlic, butter, and herbs for a warm savory bite.</p>
                        </div>
                    </li>
                    <li class="gallery-item">
                        <img src="gallary/gallary2.jpeg" alt="gallery" class="gallery-image">
                         <div class="gallery-overlay">
                        <h3 class="overlay-title">Vanilla Cupcakes</h3>
                        <p class="overlay-text">Soft vanilla sponge topped with smooth creamy frosting, a sweet treat for every occasion.</p>
                        </div>
                    </li>
                    <li class="gallery-item">
                        <img src="gallary/gallary3.jpeg" alt="gallery" class="gallery-image">
                        <div class="gallery-overlay">
                        <h3 class="overlay-title">Cheesecake Varieties</h3>
                        <p class="overlay-text">Creamy cheesecake slices with strawberry, blueberry, caramel, and chocolate toppings, each offering a unique burst of flavor.</p>
                        </div>
                    </li>
                    <li class="gallery-item">
                        <img src="gallary/gallary4.jpeg" alt="gallery" class="gallery-image">
                        <div class="gallery-overlay">
                        <h3 class="overlay-title">Fresh Fruit Tart</h3>
                        <p class="overlay-text">A delightful mix of juicy berries and orange segments layered over smooth cream in a crisp tart shell.</p>
                        </div>
                    </li>
                    <li class="gallery-item">
                        <img src="gallary/gallary5.jpeg" alt="gallery" class="gallery-image">
                        <div class="gallery-overlay">
                        <h3 class="overlay-title"> Caramel Pecan Brownies</h3>
                        <p class="overlay-text">Rich chocolate layers drizzled with golden caramel and topped with crunchy pecans, creating a decadent and indulgent treat.</p>
                        </div>
                    </li>
                    <li class="gallery-item">
                        <img src="gallary/gallary6.jpeg" alt="gallery" class="gallery-image">
                        <div class="gallery-overlay">
                        <h3 class="overlay-title">Assorted Donuts</h3>
                        <p class="overlay-text"> A colorful mix of chocolate, vanilla, sprinkles, nuts, and frosted delights, each donut offering a unique flavor and fun design.</p>
                        </div>
                    </li>
                </ul>
            </div>
        </section>

        <!--Contact section-->
        <section id="contact">
        <div class="contact-section">
            <h2 class="section-title">Contact Us</h2>
            <div class="section-content">
                <ul class="contact-info-list">
                    <li class="contact-info">
                        <i class="fa-solid fa-location-crosshairs"></i>
                        <p>123 Compsite Avenue </p>
                    </li>
                    <li class="contact-info">
                        <i class="fa-regular fa-envelope"></i>
                        <p>info@cake.com</p>
                    </li>
                    <li class="contact-info">
                        <i class="fa-solid fa-phone"></i>
                        <p>(02833) 234583</p>
                    </li>
                   
                   
                </ul>
                <form method="post" action="home6.php#contact" class="contact-form">
                    <?php if (isset($_SESSION['contact_flash'])): $contactFlash = $_SESSION['contact_flash']; unset($_SESSION['contact_flash']); ?>
                        <p class="contact-flash <?= htmlspecialchars($contactFlash['type'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($contactFlash['text'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                    <input type="text" name="contact_name" class="form-input" required placeholder="Enter your name"><br>
                    <input type="email" name="contact_email" class="form-input" required placeholder="Enter your email"><br>
                    <textarea name="contact_message" placeholder="Enter your message" class="form-input" required></textarea><br>
                    <button type="submit" name="send_contact_message" class="submit-button">Send Message</button>
                </form>
            </div>
        </div>
        </section>

        <!-- Footer section-->
        <footer class="footer-section">
            <div class="section-content">
                <p class="copyright-text"> © 2026 cake shop</p>
                <div class="social-link-list">
                            <a href="#" class="social-link"><i class="fa-brands fa-facebook"></i></a>
                            <a href="#" class="social-link"><i class="fa-brands fa-instagram"></i></a>
                            <a href="#" class="social-link"><i class="fa-brands fa-twitter"></i></a>
                </div>

                <p class="policy-text">
                    <a href="#" class="policy-link">Private policy</a>
                    <span class="separator">.</span>
                    <a href="#" class="policy-link">Refund policy</a>
                </p>
            </div>
        </footer>
    </main>

    <!-- linking swiper script -->
    <script src="https://cdn.jsdelivr.net/npm/swiper@12/swiper-bundle.min.js"></script>
    <!-- linking custom script -->
    <script src="home5.js"></script>
    <script>
        // Cart controls must still work even if the external slider library is unavailable.
        if (typeof Swiper !== 'undefined') {
          try {
            new Swiper('.slider-container.swiper', {
              loop: true,
              pagination: { el: '.slider-container .swiper-pagination' },
              navigation: { nextEl: '.slider-container .swiper-button-next', prevEl: '.slider-container .swiper-button-prev' }
            });
          } catch (error) {
            console.warn('Slider could not start, but menu controls remain available.', error);
          }
        }
        document.querySelectorAll('.add-cart-form').forEach((form) => {
          const input = form.querySelector('.quantity-input');
          const total = form.querySelector('.selected-total');
          const message = form.querySelector('.cart-message');
          const price = Number(form.dataset.price);
          const max = Number(form.dataset.max);
          const buyNow = form.closest('.menu-item').querySelector('.buy-now-link');
          const updateTotal = () => { const requested = parseInt(input.value, 10) || 1; const quantity = Math.min(max, Math.max(1, requested)); input.value = quantity; total.textContent = (price * quantity).toFixed(2); if (requested > max) message.textContent = `Only ${max} available.`; if (buyNow) { const url = new URL(buyNow.href); url.searchParams.set('qty', quantity); buyNow.href = url.toString(); } };
          form.querySelector('.quantity-minus').addEventListener('click', () => { input.value = Math.max(1, Number(input.value) - 1); updateTotal(); });
          form.querySelector('.quantity-plus').addEventListener('click', () => { input.value = Number(input.value || 0) + 1; updateTotal(); });
          input.addEventListener('input', updateTotal);
          form.addEventListener('submit', async (event) => {
            event.preventDefault(); message.textContent = 'Adding…';
            try {
              const response = await fetch('cart.php', { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest' }, body: new FormData(form) });
              const data = await response.json();
              if (!response.ok || !data.success) { message.textContent = data.message || 'Could not add product.'; return; }
              const badge = document.getElementById('cart-count'); badge.textContent = data.cartCount; badge.hidden = false;
              message.textContent = 'Added to cart ✓';
            } catch { message.textContent = 'Connection error. Please try again.'; }
          });
        });
    </script>
</body>
</html>
