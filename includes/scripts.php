<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // Puente entre el frontend y el backend: envía la acción y sus datos al controlador PHP.
  async function bbApi(action, data = {}) {
    try {
      // fetch hace un POST con JSON; ApiController.php devuelve una respuesta JSON.
      const response = await fetch(`controllers/ApiController.php?action=${encodeURIComponent(action)}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
      });
      return await response.json();
    } catch (error) {
      return { status: false, message: 'Error de comunicación con el servidor.' };
    }
  }

  // Alternar visibilidad de contraseña usando data-toggle-password="id_input"
  document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const targetId = btn.getAttribute('data-toggle-password');
      const input = document.getElementById(targetId);
      if (!input) return;

      const isPassword = input.getAttribute('type') === 'password';
      input.setAttribute('type', isPassword ? 'text' : 'password');

      const icon = btn.querySelector('i');
      if (icon) {
        icon.classList.toggle('bi-eye', !isPassword);
        icon.classList.toggle('bi-eye-slash', isPassword);
      }
    });
  });
</script>
</body>
</html>