document.addEventListener("DOMContentLoaded", function () {
  // Validación del correo electrónico (en create.html)
  const emailInput = document.getElementById("email");
  const emailFeedback = document.getElementById("emailFeedback");
  if (emailInput) {
    emailInput.addEventListener("blur", function () {
      if (!emailInput.checkValidity()) {
        emailFeedback.classList.remove("d-none");
      } else {
        emailFeedback.classList.add("d-none");
      }
    });
  }

  // Validación del formulario de registro de citas (create.html)
  const formCita = document.getElementById("formCita");
  if (formCita) {
    formCita.addEventListener("submit", function (e) {
      e.preventDefault();

      const mensajeDiv = document.getElementById("mensaje");
      const boton = this.querySelector("button");
      const formData = new FormData(this);

      // Validar DNI (8 dígitos)
      const dni = formData.get("dni");
      if (!/^\d{8}$/.test(dni)) {
        mensajeDiv.textContent = "⚠️ El DNI debe tener 8 dígitos.";
        mensajeDiv.className = "alert alert-warning";
        return;
      }

      // Validar correo electrónico
      const email = formData.get("email");

      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        mensajeDiv.textContent = "⚠️ Ingresa un correo electrónico válido.";
        mensajeDiv.className = "alert alert-warning";
        return;
      }

      // Validar fecha (no puede ser hoy ni una fecha pasada)
      const fechaInput = document.getElementById("fecha");
      const fechaSeleccionada = new Date(fechaInput.value);
      const hoy = new Date();
      hoy.setHours(0, 0, 0, 0);

      if (fechaSeleccionada <= hoy) {
        mensajeDiv.textContent = "⚠️ No se pueden agendar citas para el mismo día o fechas pasadas.";
        mensajeDiv.className = "alert alert-warning";
        return;
      }

      // Validar asunto (opcional, si deseas que sea obligatorio)
      const asunto = formData.get("asunto"); 
      if (!asunto || !asunto.trim()) {
        mensajeDiv.textContent = "⚠️ Ingresa el asunto de la cita.";
        mensajeDiv.className = "alert alert-warning";
        return;
      }

      // Estado de carga
      boton.disabled = true;
      boton.innerHTML = '<div class="spinner-border spinner-border-sm" role="status"></div> Guardando...';

      // Enviar datos al backend
      fetch("guardar_cita.php", {
        method: "POST",
        body: formData,
      })
        .then((response) => {
          if (!response.ok) throw new Error("Error en la respuesta del servidor.");
          return response.json();
        })
        .then((data) => {
          if (data.success) {
            mensajeDiv.innerHTML = `✅ ${data.message}`;
            mensajeDiv.className = "alert alert-success";
            formCita.reset();
          } else {
            mensajeDiv.innerHTML = `❌ ${data.message}`;
            mensajeDiv.className = "alert alert-danger";
          }
        })
        .catch((error) => {
          mensajeDiv.innerHTML = "❌ Error de conexión. Inténtalo de nuevo más tarde.";
          mensajeDiv.className = "alert alert-danger";
        })
        .finally(() => {
          boton.disabled = false;
          boton.innerHTML = '<i class="fas fa-save"></i> Guardar Cita';
        });
    });
  }

  // Validación del formulario de consulta de citas (consulta.html)
  const formConsulta = document.getElementById("formConsulta");
  if (formConsulta) {
    formConsulta.addEventListener("submit", function (e) {
      e.preventDefault();

      const resultadoDiv = document.getElementById("resultado");
      const mensajeDiv = document.getElementById("mensaje");
      const boton = this.querySelector("button");

      // Limpiar resultados previos
      resultadoDiv.style.display = "none";
      mensajeDiv.textContent = "";

      // Validar DNI (8 dígitos)
      const dni = document.getElementById("dniConsulta").value;
      if (!/^\d{8}$/.test(dni)) {
        mensajeDiv.textContent = "⚠️ El DNI debe tener 8 dígitos.";
        mensajeDiv.className = "alert alert-warning";
        return;
      }

      // Estado de carga
      boton.disabled = true;
      boton.innerHTML = '<div class="spinner-border spinner-border-sm" role="status"></div> Buscando...';

      // Enviar datos al backend
      fetch("consulta.php", {
        method: "POST",
        body: new FormData(this),
      })
        .then((response) => {
          if (!response.ok) throw new Error("Error en la respuesta del servidor.");
          return response.json();
        })
        .then((data) => {
          if (data.success) {
            resultadoDiv.style.display = "block";
            resultadoDiv.innerHTML = `
              <div class="cita-card">
                <h3><i class="fas fa-calendar-check"></i> Cita Registrada</h3>
                <p><i class="fas fa-id-card"></i> <strong>DNI:</strong> ${data.data.dni}</p>
                <p><i class="fas fa-user"></i> <strong>Nombre:</strong> ${data.data.nombre}</p>
                <p><i class="fas fa-calendar-day"></i> <strong>Fecha:</strong> ${data.data.fecha}</p>
                <p><i class="fas fa-clock"></i> <strong>Hora:</strong> ${data.data.hora.slice(0, 5)}</p>
                <p><i class="fas fa-clock"></i> <strong>Oficina:</strong> ${data.data.oficina}</p>
                ${
                  data.data.asunto
                    ? `<p><i class="fas fa-edit"></i> <strong>Asunto:</strong> ${data.data.asunto}</p>`
                    : ""
                }
              </div>
            `;
          } else {
            resultadoDiv.style.display = "block";
            resultadoDiv.innerHTML = `
              <div class="alert alert-warning">
                <h5>⚠️ No se encontraron citas</h5>
                <p>El DNI ingresado no tiene citas registradas.</p>
              </div>
            `;
          }
        })
        .catch((error) => {
          mensajeDiv.innerHTML = "❌ Error de conexión. Inténtalo de nuevo más tarde.";
          mensajeDiv.className = "alert alert-danger";
        })
        .finally(() => {
          boton.disabled = false;
          boton.innerHTML = '<i class="fas fa-search"></i> Buscar Cita';
        });
    });
  }
});
