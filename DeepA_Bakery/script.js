const wrapper = document.querySelector('.wrapper');
const registerLink = document.querySelector('.register-link');
const loginLink = document.querySelector('.login-link');

 registerLink.onclick= () =>{
    wrapper.classList.add('active');
 }
 loginLink.onclick= () =>{
    wrapper.classList.remove('active');
 }

 document.addEventListener("DOMContentLoaded", function(){
    if(window.location.hash === "#register"){
        document.querySelector(".form-box.register").style.display = "block";
        document.querySelector(".form-box.login").style.display = "none";
    }
});
