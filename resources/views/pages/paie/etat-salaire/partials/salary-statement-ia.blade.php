@php
  $exportUrl = route('ia.payroll.export', array_filter(array_merge(
    request()->only([
      'academic_year_id', 'statut_enseignant_id', 'ief_id', 'matricule',
      'payment_place_id', 'training_center_id', 'tabaski_only',
    ]),
    ['slug' => 'paie-etat-salaires', 'period_id' => data_get($moduleData, 'period.id')]
  ), fn ($value) => $value !== null && $value !== ''));
@endphp

{{--
  Écran de préparation IA (sélection des agents, références, signataires). L'impression
  utilise le document commun (salary-statement-document, $iaMode) inclus juste après :
  seuls les agents cochés y figurent, avec totaux et montant en lettres recalculés.
--}}
<section class="salary-ia-statement" data-salary-ia aria-labelledby="salaryIaTitle">
  <header class="salary-ia-screen-header">
    <h3 id="salaryIaTitle">{{ $statement['heading'] ?? 'État des salaires' }}</h3>
  </header>

  <div class="salary-ia-toolbar">
    <button class="btn-secondary" type="button" data-salary-ia-check="1"><i class="fa-solid fa-square-check" aria-hidden="true"></i> Tous cocher</button>
    <button class="btn-secondary" type="button" data-salary-ia-check="0"><i class="fa-regular fa-square" aria-hidden="true"></i> Tous décocher</button>
    <span class="salary-ia-selection"><strong data-salary-ia-count>0</strong> / {{ $statementRows->count() }} agent(s) coché(s)</span>
  </div>

  <div class="salary-statement-table-wrap salary-ia-table-wrap">
    <table class="salary-statement-table salary-ia-table">
      <thead>
        <tr>
          <th class="salary-ia-check" scope="col"><span class="sr-only">Sélection</span></th>
          <th scope="col">N° Ordre</th>
          <th scope="col">Prénom(s)</th>
          <th scope="col">Nom</th>
          <th class="salary-statement-amount" scope="col">Net perçu</th>
          <th scope="col">N° CNI</th>
          <th scope="col">Banque</th>
          <th scope="col">N° Compte</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($statementRows as $row)
          <tr data-salary-ia-row data-reference="{{ $row['reference'] ?? '' }}" data-net="{{ (float) ($row['net'] ?? 0) }}">
            <td class="salary-ia-check">
              
              {{-- Comme FINPRONET : toutes les lignes sont cochées à l'ouverture. --}}
              <input type="checkbox" checked aria-label="Inclure {{ $row['first_name'] ?? '' }} {{ $row['last_name'] ?? '' }}" data-salary-ia-box>
            </td>
            <td>{{ $row['sequence'] ?? $loop->iteration }}</td>
            <td>{{ $row['first_name'] ?? '—' }}</td>
            <td>{{ $row['last_name'] ?? '—' }}</td>
            <td class="salary-statement-amount">{{ $row['net_display'] ?? '0' }}</td>
            <td>{{ $row['cni'] ?? '—' }}</td>
            <td>{{ $row['bank'] ?? '—' }}</td>
            <td>{{ $row['account'] ?? '—' }}</td>
          </tr>
        @empty
          <tr><td colspan="8">Aucun agent ne correspond aux critères sélectionnés.</td></tr>
        @endforelse
      </tbody>
      @if ($statementRows->isNotEmpty())
        <tfoot>
          <tr>
            <td class="salary-ia-check"></td>
            <td colspan="3">TOTAL DES AGENTS COCHÉS</td>
            <td class="salary-statement-amount" data-salary-ia-total-cell>0</td>
            <td colspan="3"></td>
          </tr>
        </tfoot>
      @endif
    </table>
  </div>

  <div class="salary-ia-actions">
    <div class="salary-ia-choices">
      <div class="salary-statement-ordonnateur" role="radiogroup" aria-labelledby="salaryIaSignataireLabel">
        <span id="salaryIaSignataireLabel">Signataire</span>
        <div class="salary-statement-segmented">
          <label><input type="radio" name="salary_ia_signataire" value="IA" checked data-salary-ia-signataire><span>IA</span></label>
          <label><input type="radio" name="salary_ia_signataire" value="IEF" data-salary-ia-signataire><span>IEF</span></label>
        </div>
      </div>
      <div class="salary-statement-ordonnateur" role="radiogroup" aria-labelledby="salaryIaOrdonnateurLabel">
        <span id="salaryIaOrdonnateurLabel">Ordonnateur de crédit</span>
        <div class="salary-statement-segmented">
          <label><input type="radio" name="salary_ia_ordonnateur" value="IEF" data-salary-ia-ordonnateur><span>IEF</span></label>
          <label><input type="radio" name="salary_ia_ordonnateur" value="IA" checked data-salary-ia-ordonnateur><span>IA</span></label>
        </div>
      </div>
      <label class="salary-ia-visa-option">
        <input type="checkbox" data-salary-ia-hide-visa>
        Ne pas afficher « VISA ORDONNATEUR DE CRÉDIT » sur l'état
      </label>
    </div>

    {{--
      N° Carton : N° d'autorisation des ventilations « salaire » de l'IA (niveau IA ou ses IEF),
      de l'année académique et du statut de l'état (cf. EtatSalaireCartons).
      N° Bon d'engagement : crédit disponible du carton choisi (montant − déjà engagé,
      comme la colonne « Disponible » des ventilations) ; non modifiable.
    --}}
    @php $cartons = collect($statement['cartons'] ?? []); @endphp
    <div class="salary-ia-fields">
      <div class="form-group salary-ia-carton">
        <label for="salaryIaCarton">N° Carton</label>
        <select class="form-control" id="salaryIaCarton" data-salary-ia-input="carton">
          <option value="">{{ $cartons->isEmpty() ? 'Aucune ventilation pour cette période' : 'Choisir un N° d’autorisation' }}</option>
          @foreach ($cartons as $carton)
            <option value="{{ $carton['numero'] }}"
                    data-disponible-value="{{ (float) ($carton['disponible'] ?? 0) }}"
                    data-disponible="{{ number_format((float) ($carton['disponible'] ?? 0), 0, ',', ' ') }} FCFA">{{ $carton['label'] }}</option>
          @endforeach
        </select>
      </div>
      <div class="form-group">
        <label for="salaryIaBon">N° Bon d'engagement</label>
        <input class="form-control" id="salaryIaBon" type="text" readonly placeholder="Choisir un N° Carton" data-salary-ia-input="bon">
      </div>
    </div>

    {{-- Total net des agents cochés supérieur au disponible du carton : impression et SICA bloqués. --}}
    <div class="salary-ia-alert" role="alert" data-salary-ia-insufficient hidden>
      <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
      <div>
        <strong>Fonds insuffisants pour générer l’état des salaires du mois de {{ $statement['period_label'] ?? '' }}.</strong>
        <span>Total de l’état : <b data-salary-ia-insufficient-total></b> FCFA — Disponible sur le carton : <b data-salary-ia-insufficient-available></b> FCFA.</span>
      </div>
    </div>

    <div class="salary-ia-buttons">
      <button class="btn-secondary" type="button" data-salary-ia-recalc><i class="fa-solid fa-calculator" aria-hidden="true"></i> Recalculer montant</button>
      <output class="salary-ia-total" data-salary-ia-total>0</output>
      <span class="salary-ia-buttons-spacer"></span>
      <button class="btn-secondary" type="button" onclick="window.close()"><i class="fa-solid fa-xmark" aria-hidden="true"></i> Fermer</button>
      <a class="btn-secondary is-disabled" href="{{ $exportUrl }}" data-salary-ia-sica><i class="fa-solid fa-file-csv" aria-hidden="true"></i> Fichier SICA</a>
      <button class="btn-primary" type="button" data-salary-ia-print-button><i class="fa-solid fa-print" aria-hidden="true"></i> Imprimer</button>
    </div>
  </div>
</section>

@push('scripts')
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      const root = document.querySelector('[data-salary-ia]');
      if (!root) return;

      // À l'impression (y compris Ctrl+P) : le document commun remplace la liste à cocher.
      document.body.classList.add('salary-ia-printing');
      const statementDoc = document.querySelector('[data-salary-statement="ia"]');

      const rows = Array.from(root.querySelectorAll('[data-salary-ia-row]'));
      const totalOutput = root.querySelector('[data-salary-ia-total]');
      const totalCell = root.querySelector('[data-salary-ia-total-cell]');
      const countOutput = root.querySelector('[data-salary-ia-count]');
      const sica = root.querySelector('[data-salary-ia-sica]');
      const printButton = root.querySelector('[data-salary-ia-print-button]');
      const cartonSelect = root.querySelector('#salaryIaCarton');
      const insufficientAlert = root.querySelector('[data-salary-ia-insufficient]');
      const money = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 });
      const titles = {
        IA: 'L’Inspecteur d’Académie (IA)',
        IEF: 'L’Inspecteur de l’Éducation et de la Formation (IEF)',
      };

      // Total et nombre des agents cochés ; les lignes décochées ne s'impriment pas.
      const recalc = () => {
        let total = 0;
        let count = 0;
        const kept = new Set();
        rows.forEach((row) => {
          const checked = row.querySelector('[data-salary-ia-box]').checked;
          row.classList.toggle('is-selected', checked);
          if (checked) {
            total += Number(row.dataset.net) || 0;
            count += 1;
            kept.add(row.dataset.reference);
          }
        });
        if (statementDoc && window.SalaryStatement) window.SalaryStatement.refresh(statementDoc, kept);
        const formatted = money.format(total);
        if (totalOutput) totalOutput.textContent = formatted;
        if (totalCell) totalCell.textContent = formatted;
        if (countOutput) countOutput.textContent = count;

        // Fonds insuffisants : total des agents cochés > disponible du carton choisi.
        const option = cartonSelect?.selectedOptions[0];
        const hasCarton = !!option && option.value !== '';
        const available = hasCarton ? Number(option.dataset.disponibleValue) || 0 : 0;
        const insufficient = hasCarton && total > available;
        if (insufficientAlert) {
          insufficientAlert.hidden = !insufficient;
          insufficientAlert.querySelector('[data-salary-ia-insufficient-total]').textContent = formatted;
          insufficientAlert.querySelector('[data-salary-ia-insufficient-available]').textContent = money.format(available);
        }
        // Ctrl+P : l'état n'est pas imprimé, seul le message l'est.
        document.body.classList.toggle('salary-ia-insufficient', insufficient);

        const blocked = count === 0 || insufficient;
        if (sica) sica.classList.toggle('is-disabled', blocked);
        if (printButton) printButton.disabled = blocked;
      };

      root.querySelectorAll('[data-salary-ia-check]').forEach((button) => {
        button.addEventListener('click', () => {
          const state = button.dataset.salaryIaCheck === '1';
          rows.forEach((row) => { row.querySelector('[data-salary-ia-box]').checked = state; });
          recalc();
        });
      });
      root.addEventListener('change', (event) => {
        if (event.target.matches('[data-salary-ia-box]')) recalc();
      });
      root.querySelector('[data-salary-ia-recalc]')?.addEventListener('click', recalc);

      // Fichier SICA : les bulletins décochés sont exclus de l'export.
      sica?.addEventListener('click', (event) => {
        const unchecked = rows.filter((row) => !row.querySelector('[data-salary-ia-box]').checked);
        if (unchecked.length === rows.length || sica.classList.contains('is-disabled')) {
          event.preventDefault();
          return;
        }
        const url = new URL(sica.href, window.location.origin);
        url.searchParams.delete('exclude[]');
        unchecked.forEach((row) => url.searchParams.append('exclude[]', row.dataset.reference));
        sica.href = url.toString();
      });

      // Champs et choix reportés sur le document imprimé (non enregistrés).
      root.querySelectorAll('[data-salary-ia-input]').forEach((input) => {
        const key = input.dataset.salaryIaInput;
        input.addEventListener('input', () => {
          const value = input.value.trim();
          statementDoc?.querySelectorAll('[data-statement-ref="' + key + '"]').forEach((el) => { el.textContent = value; });
          statementDoc?.querySelectorAll('[data-statement-ref-line="' + key + '"]').forEach((el) => { el.hidden = value === ''; });
        });
      });
      // N° Carton choisi → N° Bon d'engagement = crédit disponible du carton.
      const carton = root.querySelector('#salaryIaCarton');
      const bon = root.querySelector('#salaryIaBon');
      carton?.addEventListener('change', () => {
        bon.value = carton.selectedOptions[0]?.dataset.disponible || '';
        bon.dispatchEvent(new Event('input'));
        recalc(); // contrôle des fonds
      });

      const bindRadio = (selector, key) => {
        root.querySelectorAll(selector).forEach((radio) => {
          radio.addEventListener('change', () => {
            if (!radio.checked) return;
            statementDoc?.querySelectorAll('[data-statement-sign="' + key + '"]')
              .forEach((el) => { el.textContent = titles[radio.value]; });
          });
        });
      };
      bindRadio('[data-salary-ia-signataire]', 'signataire');
      bindRadio('[data-salary-ia-ordonnateur]', 'ordonnateur');
      // Masque le visa de l'ordonnateur sans décaler les autres signatures.
      root.querySelector('[data-salary-ia-hide-visa]')?.addEventListener('change', (event) => {
        statementDoc?.querySelectorAll('[data-statement-visa]')
          .forEach((el) => el.classList.toggle('is-masked', event.target.checked));
      });

      printButton?.addEventListener('click', () => {
        recalc();
        if (!printButton.disabled) window.print();
      });

      recalc();
    });
  </script>
@endpush
