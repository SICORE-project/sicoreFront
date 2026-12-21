(function () {
  'use strict';
  // Même algorithme que App\Support\TeacherRib::key (back et front).
  function ribKey(bank, branch, account) {
    if (!/^SN[0-9]{3}$/.test(bank) || !/^[0-9]{5}$/.test(branch) || !/^[0-9]{12}$/.test(account)) return '';
    var sum = 17 * Number('25' + bank.slice(2)) + 53 * Number(branch)
      + 81 * Number(account.slice(0, 6)) + 3 * Number(account.slice(6));
    return String(97 - sum % 97).padStart(2, '0');
  }

  /**
   * Compare la clé saisie à la clé calculée.
   * Retourne '' si tout concorde (ou si le RIB est incomplet), sinon le message d'erreur.
   */
  function ribKeyProblem(bank, branch, account, key) {
    var expected = ribKey(bank, branch, account);
    if (!expected || !/^[0-9]{2}$/.test(key) || key === expected) return '';
    return 'La clé RIB saisie (' + key + ') ne correspond pas à la clé calculée par le système (' + expected
      + '). Vérifiez le code guichet, le numéro de compte et la clé.';
  }

  if (typeof module !== 'undefined') module.exports = { ribKey: ribKey, ribKeyProblem: ribKeyProblem };
  if (typeof document === 'undefined') return;

  var checks = {};
  window.teacherRibCheck = function (prefix) { if (checks[prefix]) checks[prefix](); };

  document.addEventListener('DOMContentLoaded', function () {
    ['teacher-', 'edit-teacher-'].forEach(function (prefix) {
      var bank = document.getElementById(prefix + 'code-banque');
      var branch = document.getElementById(prefix + 'code-guichet');
      var account = document.getElementById(prefix + 'numero-compte');
      var key = document.getElementById(prefix + 'cle-rib');
      if (!bank || !branch || !account || !key) return;
      function check() {
        var problem = ribKeyProblem(bank.value, branch.value, account.value, key.value);
        key.setCustomValidity(problem);
        // Code guichet et numéro de compte signalés « à vérifier » : l'erreur peut venir de l'un d'eux.
        branch.setCustomValidity(problem ? 'Code guichet à vérifier : il ne correspond pas à la clé RIB saisie.' : '');
        account.setCustomValidity(problem ? 'Numéro de compte à vérifier : il ne correspond pas à la clé RIB saisie.' : '');
        // Affichage sous chaque champ par le mécanisme commun (teacher-validation.js).
        [key, branch, account].forEach(function (field) {
          if (window.validateTeacherField && (problem || field.value)) window.validateTeacherField(field);
          else field.classList.toggle('is-invalid', Boolean(problem));
        });
      }
      checks[prefix] = check;

      [bank, branch, account, key].forEach(function (field) {
        field.addEventListener('input', function () {
          if (field === bank) {
            field.value = field.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 5);
          } else {
            var length = field === branch ? 5 : (field === key ? 2 : 12);
            field.value = field.value.replace(/[^0-9]/g, '').slice(0, length);
          }
          // Après teacher-field-rules.js, qui réinitialise la validité à chaque saisie.
          setTimeout(check, 0);
        });
        field.addEventListener('change', function () { setTimeout(check, 0); });
      });
      var form = bank.closest('form');
      if (form) form.addEventListener('reset', function () { setTimeout(check, 0); });
      check();
    });
  });
})();
