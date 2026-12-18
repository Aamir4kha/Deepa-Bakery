const navLinks = document.querySelectorAll(".nav-menu .nav-link");
const menuOpenButton = document.querySelector("#menu-open-button");
const menuCloseButton = document.querySelector("#menu-close-button");




menuOpenButton.addEventListener("click",()=>{
    //Toggle mobile menu visibiity
    document.body.classList.toggle("show-mobail-menu");
});

// Close menu when the close button is clicked
menuCloseButton.addEventListener("click",()=> menuOpenButton.click());

// Close menu when the nav link close is clicked
navLinks.forEach(link => 
  {link.addEventListener("click",() => menuOpenButton.click());
});


// Initialize Swiper
const swiper = new Swiper('.slider-wrapper', {
  loop: true,
  grabCursor: true,
  spaceBetween: 25,

  // If we need pagination
  pagination: {
    el: '.swiper-pagination',
    clickable: true,
    dynamicBullets: true,
  },

  // Navigation arrows
  navigation: {
    nextEl: '.swiper-button-next',
    prevEl: '.swiper-button-prev',
  },

  //autoplay enable 
  autoplay: {
    delay: 3000, // har 3 second me slide change hoga
    disableOnInteraction: false // user click kare to bhi autoplay continue rahe
  },
  //Responsive breakpoints
  breakpoints: {
    0:{
        slidesPerView: 1
    },
    768:{
        slidesPerView: 2
    },
    1024:{
        slidesPerView: 3
    }
  }
});