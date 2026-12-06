(() => {
  // Browser validation: HTML5 attributes handle required/email/minlength.
  // This script adds the one check HTML5 cannot do: password confirmation.
  const form = document.getElementById('register-form');
  if (!form) return;

  const password = form.elements['password'];
  const confirm  = form.elements['password_confirm'];

  function checkMatch() {
    confirm.setCustomValidity(
      password.value !== confirm.value ? 'The two passwords do not match.' : ''
    );
  }

  password.addEventListener('input', checkMatch);
  confirm.addEventListener('input', checkMatch);
})();