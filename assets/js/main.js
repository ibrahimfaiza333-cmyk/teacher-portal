// assets/js/main.js

// Auto-dismiss alerts after 4 seconds
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.alert.alert-success, .alert.alert-warning').forEach(alert => {
    setTimeout(() => {
      const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
      bsAlert.close();
    }, 4000);
  });

  // Confirm delete buttons
  document.querySelectorAll('[data-confirm]').forEach(btn => {
    btn.addEventListener('click', e => {
      if (!confirm(btn.dataset.confirm)) e.preventDefault();
    });
  });

  // Grade form: live total calculation
  document.querySelectorAll('.grade-input').forEach(input => {
    input.addEventListener('input', updateRowTotal);
  });
});

function updateRowTotal(e) {
  const row    = e.target.closest('tr');
  if (!row) return;
  const inputs = row.querySelectorAll('.grade-input');
  let sum = 0;
  inputs.forEach(i => sum += parseFloat(i.value) || 0);
  const totalCell = row.querySelector('.total-cell');
  if (totalCell) totalCell.textContent = sum.toFixed(1);
}

// Attendance: set all radios to a value
function setAll(val) {
  document.querySelectorAll(`.att-radio[value="${val}"]`).forEach(r => r.checked = true);
}