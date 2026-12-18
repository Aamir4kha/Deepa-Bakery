// Function to toggle password visibility
function togglePassword(field, icon){
    if(field.type === "password"){
        field.type = "text";
        icon.classList.remove("fa-eye");
        icon.classList.add("fa-eye-slash");
    } else {
        field.type = "password";
        icon.classList.remove("fa-eye-slash");
        icon.classList.add("fa-eye");
    }
}

// Add event listeners to all password fields
document.querySelectorAll(".password-wrapper").forEach(wrapper => {
    const input = wrapper.querySelector("input");
    const icon = wrapper.querySelector(".toggle-eye");

    // Show icon only when user types something
    input.addEventListener("input", () => {
        if(input.value.length > 0){
            icon.style.display = "block";
        } else {
            icon.style.display = "none";
            icon.classList.remove("fa-eye-slash");
            icon.classList.add("fa-eye");
            input.type = "password";
        }
    });

    // Toggle password on icon click
    icon.addEventListener("click", () => {
        togglePassword(input, icon);
    });
});
