document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.book-card').forEach(function (card) {
    card.addEventListener('click', function () {
      card.classList.toggle('flipped');
    });
  });
});
