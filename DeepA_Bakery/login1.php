<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login and registration</title>
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="https://v2.boxicons.com/">
    <link rel="stylesheet" href="login1.css">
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
                    <a href="home6.php" class="nav-link">Home</a>
                </li>
                <li class="nav-item">
                    <a href="home6.php #about" class="nav-link">About</a>
                </li>
                <li class="nav-item">
                    <a href="home6.php #menu" class="nav-link">Menu</a>
                </li>
                <li class="nav-item">
                    <a href="home6.php #testimonials" class="nav-link">Testimonials</a>
                </li>
                <li class="nav-item">
                    <a href="home6.php #gallery" class="nav-link">Gallery</a>
                </li>
                <li class="nav-item">
                    <a href="home6.php #contact" class="nav-link">Contact</a>
                </li>
                <li class="nav-item">
                    <a href="login1.php" class="nav-link">Login</a>
                </li>
            </ul>
            <button id="menu-open-button" class="fas fa-bars"></button>
        </nav>
    </header>
    <section class="login-section">
        <div class="section-content">
        <div class="login-details">
        <div class="wrapper">
            <span class="bg-animate"></span>
            <span class="bg-animate2"></span>
            <div class="form-box login">
                <?php
                    if(isset($_SESSION['error']))
                    {
                        echo "<div style='color:red; text-align:center; margin-bottom:10px;'>".$_SESSION['error']."</div>";
                        unset($_SESSION['error']);
                    }
                ?>

            <h2 class="animation" style="--i:0; --j:21;">Login</h2>
            <form action="logindb.php" method="POST">
                <div class="input-box animation" style="--i:1; --j:22;">
                    <input type="text" name="login_id" required autocomplete="username">
                    <label>Username or Email</label>
                    <img src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAABQAAAAUCAYAAACNiR0NAAAA9klEQVR4AayTiw3CMAwFKyaBTWASYBJgEtgENoFN4F2kRqnrxGkFsnHiz8Vp3c3w518vcKtz99JQIiCgpyhvKfYre5VWJQLeVWk7u8iHX2YuLeBJ6RYmVxJiaWH/WkCba/fuYS3gxxLM3o1HQLdI4JfUjUXAg1MI6Cy/Ky0gBRQDBXCTg/VOFr/MXCIgFRQ/tGD+uKqWdWkBGWogDHSpzCBj0/2WAQHg62CIKSwVGFByOHDSrtchiQAmiZUNB5KfwxZIkA5zQseCw3OnFkiwgzFLOY6eEsizGf1Lbb5VCVwKsfnpdiWQGWNw1yr1QwlkgHGu1dTxDwAA//+o6FqpAAAABklEQVQDABjhNylZWpbRAAAAAElFTkSuQmCC"/>
                </div>
                <div class="input-box animation" style="--i:2; --j:23">
                    <input type="password" name="password"required>
                    <label>Password</label>
                    <img src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAABQAAAAUCAYAAACNiR0NAAAA3klEQVR4AeyU4RHCIAyFOSfRSdRNdBOdRJ1EN9FN9H1AvCNeY7nqv3q8BAj5iLRlkX786wFutPdSCts3IICrCE8Jf5c/SczLfbYISBIAKnso9Szhd/KD0AhIonLTUWYl7SU8YDZBmmpbBFzXpYfqzV1qx+J1WFwE5C/fyrLG2hzxJsAgAhLv1hCQ86MCRN+LjYhxjnjGWR5IkFeEp8gCxvS9LGavEuuYSx5IJTnQaag0p3hgnpxiZuCU0yu5fz9DbpOyVZ995/kKuUnsWx2LbHI8EMhWhmtqrLjWlFLaCwAA//9aoe8uAAAABklEQVQDAOpzIIlY9wMdAAAAAElFTkSuQmCC"/>
                </div>
                <button class="btn animation" style="--i:3; --j:24" type="submit">Login</button>
                <div class="logreg-link animation"style="--i:4; --j:25">
                    <p>Don't have an account? <a href="# " class="register-link">Register</a></p>

                </div>
                <div class="logreg-link animation" style="--i:5; --j:26">
                    <p><a href="forgot_password.php">Forgot Password?</a></p>
                </div>

            </form>
            </div>
            <div class="info-text login"><h2 class="animation" style="--i:0;--j:20;">Welcome Back!</h2>
                <p class="animation" style="--i:1; --j:21;">Your our shop, cake shop.</p>
        </div>
        <section id="register">
         <div class="form-box register">
            <?php
                if(isset($_SESSION['register_error']))
                {
                    echo "<div style='color:red; text-align:center; margin-bottom:10px;'>".$_SESSION['register_error']."</div>";
                    unset($_SESSION['register_error']);
                }
                if(isset($_SESSION['register_success']))
                {
                    echo "<div style='color:green; text-align:center; margin-bottom:10px;'>".$_SESSION['register_success']."</div>";
                    unset($_SESSION['register_success']);
                }
            ?>

            <h2 class="animation" style="--i:17; --j:0;">Sign up</h2>
            <form action="register.php" method="POST">
                <div class="input-box animation" style="--i:18; --j:1;">
                    <input type="text" name="username"required>
                    <label>Username</label>
                    <img src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAABQAAAAUCAYAAACNiR0NAAAA9klEQVR4AayTiw3CMAwFKyaBTWASYBJgEtgENoFN4F2kRqnrxGkFsnHiz8Vp3c3w518vcKtz99JQIiCgpyhvKfYre5VWJQLeVWk7u8iHX2YuLeBJ6RYmVxJiaWH/WkCba/fuYS3gxxLM3o1HQLdI4JfUjUXAg1MI6Cy/Ky0gBRQDBXCTg/VOFr/MXCIgFRQ/tGD+uKqWdWkBGWogDHSpzCBj0/2WAQHg62CIKSwVGFByOHDSrtchiQAmiZUNB5KfwxZIkA5zQseCw3OnFkiwgzFLOY6eEsizGf1Lbb5VCVwKsfnpdiWQGWNw1yr1QwlkgHGu1dTxDwAA//+o6FqpAAAABklEQVQDABjhNylZWpbRAAAAAElFTkSuQmCC"/>
                </div>
                 <div class="input-box animation" style="--i:19; --j:2;">
                    <input type="email" name="email" required
                        pattern="[A-Za-z0-9._%+-]+@gmail\.com"
                        title="Only a Gmail address is allowed, for example abc@gmail.com">
                    <label>Email</label>
                    <img src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAABQAAAAUCAYAAACNiR0NAAAA80lEQVR4AdTT7xHBQBAF8IxG0AmdUAkqQSV0Qie8X2bW+JMMMr4w92x29+273ctl1Pz491+Ck0y/HohF6tp1P/IpkdVAbFN3CJoSnHGCc/DtUgM0JiVYIvs8TAOEmLfrGAY+m8fm1mHr5G8cEJvHboK+VRw8HOfPvgg6XGcp6QXZXTG/oBtx1pj4bJt/HlnQbg6YIDFd6Lae+XjyePj8Fl2CEkjeuN35ip+7kpd7QJ9gkQjrgqAYyxfnv+CdoALFurnEYWP61yeC/dUdmf8RdCXcq44hPg7twjzXyASXCQyFu6n24UshapchuE1XHaa536wrAAAA//9VMkAsAAAABklEQVQDAN69RClryNrqAAAAAElFTkSuQmCC"/>
                </div>
                <div class="input-box animation" style="--i:20; --j:3;">
                    <input type="password" name="password" required minlength="8"
                        pattern="(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9]).{8,}"
                        title="Password must be at least 8 characters and include an uppercase letter, a number, and a symbol.">
                    <label>Password</label>
                    <img src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAABQAAAAUCAYAAACNiR0NAAAA3klEQVR4AeyU4RHCIAyFOSfRSdRNdBOdRJ1EN9FN9H1AvCNeY7nqv3q8BAj5iLRlkX786wFutPdSCts3IICrCE8Jf5c/SczLfbYISBIAKnso9Szhd/KD0AhIonLTUWYl7SU8YDZBmmpbBFzXpYfqzV1qx+J1WFwE5C/fyrLG2hzxJsAgAhLv1hCQ86MCRN+LjYhxjnjGWR5IkFeEp8gCxvS9LGavEuuYSx5IJTnQaag0p3hgnpxiZuCU0yu5fz9DbpOyVZ995/kKuUnsWx2LbHI8EMhWhmtqrLjWlFLaCwAA//9aoe8uAAAABklEQVQDAOpzIIlY9wMdAAAAAElFTkSuQmCC"/>
                </div>
                <button class="btn animation " type="submit" style="--i:21; --j:4;">Sign Up</button>
                <div class="logreg-link animation" style="--i:22; --j:5;">
                    <p>Already have an account? <a href="#" class="login-link">Login</a></p>

                </div>
            </form>
         </div>
         <div class="info-text register "><h2 class="animation" style="--i:17; --j:0;">Welcome </h2>
                <p class="animation" style="--i:18; --j:1;">Thanks for visit my cake website</p>
        </div>
        </div>
        
            </div>
        </div>
        </section>
    </section>
    <script>
const wrapper = document.querySelector('.wrapper');
const registerLink = document.querySelector('.register-link');
const loginLink = document.querySelector('.login-link');

// Toggle by clicking links
registerLink.onclick = () =>{
    wrapper.classList.add('active');
}
loginLink.onclick = () =>{
    wrapper.classList.remove('active');
}

// Auto toggle if URL has #register
document.addEventListener("DOMContentLoaded", function(){
    if(window.location.hash === "#register"){
        wrapper.classList.add('active');   // show register form
    }
});
</script>
</body>
</html>

    <script src="script.js"></script>
    
    
</body>
</html>

  
