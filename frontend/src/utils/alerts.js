import Swal from 'sweetalert2'

export const alertError = (title, text = '') => Swal.fire({
  icon: 'error',
  title,
  text,
  confirmButtonText: 'Entendido',
})

export const alertSuccess = (title, text = '') => Swal.fire({
  icon: 'success',
  title,
  text,
  confirmButtonText: 'Aceptar',
})

export const alertWarning = (title, text = '') => Swal.fire({
  icon: 'warning',
  title,
  text,
  confirmButtonText: 'Entendido',
})

export const alertConfirm = (title, text = '') => Swal.fire({
  icon: 'question',
  title,
  text,
  showCancelButton: true,
  confirmButtonText: 'Sí',
  cancelButtonText: 'Cancelar',
})

export const alertInput = async ({ title, text = '', inputLabel = '', inputValue = '', inputValidator }) => {
  const result = await Swal.fire({
    icon: 'question',
    title,
    text,
    input: 'textarea',
    inputLabel,
    inputValue,
    inputAttributes: { maxlength: '1000' },
    showCancelButton: true,
    confirmButtonText: 'Continuar',
    cancelButtonText: 'Cancelar',
    inputValidator,
  })

  return result.isConfirmed ? result.value : null
}
