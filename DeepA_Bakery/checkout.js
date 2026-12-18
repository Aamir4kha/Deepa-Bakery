const savedAddress = document.getElementById('saved-address');
const addressForm = document.getElementById('address-form-section');

document.querySelector('[data-action="edit-address"]')?.addEventListener('click', () => {
    savedAddress.classList.add('hidden');
    addressForm.classList.remove('hidden');
});

document.querySelector('[data-action="cancel-edit"]')?.addEventListener('click', () => {
    addressForm.classList.add('hidden');
    savedAddress.classList.remove('hidden');
});
