/**
 * Pages statiques : le contenu est rendu par le serveur dans la langue
 * d'interface (?lang=). Le sélecteur de langue (i18n.js) ne fait que mettre
 * à jour l'URL et retraduire les éléments .translate sans recharger : on
 * recharge ici pour obtenir le contenu dans la nouvelle langue.
 */
document.addEventListener('ottis:languagechange', () => {
  window.location.reload();
});
