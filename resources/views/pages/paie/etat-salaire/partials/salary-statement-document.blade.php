{{--
  Document officiel de l'état des salaires — modèle unique, superadmin et comptes IA.
  Paramètres :
    $statement   données salary_statement du back ;
    $iaMode      (bool) compte IA : document réservé à l'impression, lignes filtrées
                 par la liste à cocher de partials/salary-statement-ia.blade.php ;
    $signataire  / $ordonnateur  libellés initiaux des signataires.
--}}
@php
  $iaMode = (bool) ($iaMode ?? false);
  $statementRows = collect($statement['rows'] ?? []);
  $statementColumns = collect($statement['columns'] ?? []);
  $scopeLabel = $statementRows->pluck('corps')->filter()->unique()->join(', ') ?: 'Tous les corps';
  $iaLabel = $statementRows->pluck('ia')->filter()->unique()->join(', ') ?: ($moduleData['scope_label'] ?? 'Toutes les IA');
  $iefLabel = $statementRows->pluck('ief')->filter()->unique()->join(', ') ?: 'Toutes les IEF';
  $netTotal = (float) $statementRows->sum('net');
  $signataire = $signataire ?? ($statement['signatory'] ?? 'Le responsable habilité de la paie');
  $ordonnateur = $ordonnateur ?? 'L’Inspecteur de l’Éducation et de la Formation (IEF)';
  // Montant en lettres côté serveur (mis à jour en JS quand la sélection IA change).
  $netWords = class_exists(\NumberFormatter::class)
    ? mb_strtoupper((new \NumberFormatter('fr', \NumberFormatter::SPELLOUT))->format((int) round($netTotal)).' francs')
    : '';
  $money = fn ($amount) => number_format((float) $amount, 0, ',', ' ');
@endphp

<article @class(['salary-statement-document', 'is-print-only' => $iaMode]) data-salary-statement="{{ $iaMode ? 'ia' : 'auto' }}">
  <header class="salary-statement-official-header">
    <div class="salary-statement-republic">
      <img src="{{ asset('assets/images/flag-senegal.svg') }}" alt="Drapeau du Sénégal">
      <div><strong>République du Sénégal</strong><span>Un Peuple · Un But · Une Foi</span></div>
    </div>
    <div class="salary-statement-title">
      <span>Ministère de l’Emploi et de la Formation Professionnelle et Technique</span>
      <h2>État des salaires</h2>
      <strong>{{ mb_strtoupper($statement['period_label'] ?? '') }}</strong>
    </div>
    <div class="salary-statement-edition-meta">
      <span>Année académique</span><strong>{{ $statement['academic_year'] ?? 'Non renseignée' }}</strong><small>Édité le {{ $statement['generated_at'] ?? '' }}</small>
    </div>
  </header>

  @if (! empty($statement['heading']))
    <h3 class="salary-statement-heading">{{ $statement['heading'] }}</h3>
  @endif

  @if ($iaMode)
    {{-- Références saisies par l'IA ; chaque ligne n'apparaît que si elle est renseignée. --}}
    <p class="salary-statement-refs">
      <span data-statement-ref-line="carton" hidden>N° Carton : <strong data-statement-ref="carton"></strong></span>
      <span data-statement-ref-line="bon" hidden>N° Bon d'engagement : <strong data-statement-ref="bon"></strong></span>
    </p>
  @endif

  <section class="salary-statement-scope" aria-label="Périmètre de l’état">
    <div><span>Corps</span><strong>{{ $scopeLabel }}</strong></div>
    <div><span>Inspection académique</span><strong>{{ $iaLabel }}</strong></div>
    <div><span>IEF</span><strong>{{ $iefLabel }}</strong></div>
    <div><span>Effectif</span><strong><span data-statement-count>{{ $statementRows->count() }}</span> agent(s)</strong></div>
    {{-- Montant total net à payer de l'état. --}}
    <div><span>Montant total</span><strong><span data-statement-net>{{ $money($netTotal) }}</span> FCFA</strong></div>
  </section>

  <div class="salary-statement-table-wrap">
    <table class="salary-statement-table">
      <thead><tr>
        @foreach ($statementColumns as $column)
          <th @class(['salary-statement-amount' => ! empty($column['amount'])])>{{ $column['label'] }}</th>
        @endforeach
      </tr></thead>
      <tbody>
        @forelse ($statementRows as $row)
          <tr data-statement-row data-reference="{{ $row['reference'] ?? '' }}" data-net="{{ (float) ($row['net'] ?? 0) }}">
            @foreach ($statementColumns as $column)
              @php
                $key = $column['key'];
                $isAmount = ! empty($column['amount']);
                $value = $isAmount ? ($row[$key.'_display'] ?? '0') : ($row[$key] ?? '');
              @endphp
              <td @class(['salary-statement-amount' => $isAmount])
                  @if ($isAmount) data-amount-key="{{ $key }}" data-amount="{{ (float) ($row[$key] ?? 0) }}" @endif
                  @if ($key === 'sequence') data-statement-sequence @endif>
                @if ($key === 'signature')
                  <span class="salary-statement-signature-line" aria-label="Zone d’émargement"></span>
                @else
                  {{ $value }}
                @endif
              </td>
            @endforeach
          </tr>
        @empty
          <tr>
            <td class="salary-statement-empty" colspan="{{ max(1, $statementColumns->count()) }}">Aucun bulletin ne correspond aux critères sélectionnés.</td>
          </tr>
        @endforelse
      </tbody>
      @if ($statementRows->isNotEmpty())
        <tfoot>
          <tr>
          @foreach ($statementColumns as $column)
            @php $key = $column['key']; @endphp
            <td @class(['salary-statement-amount' => ! empty($column['amount'])])
                @if (! empty($column['amount'])) data-total-key="{{ $key }}" @endif>
              @if ($key === 'first_name') TOTAL GÉNÉRAL
              @elseif (! empty($column['amount'])) {{ data_get($statement, 'totals.'.$key, '0') }}
              @endif
            </td>
          @endforeach
        </tr>
      </tfoot>
      @endif
    </table>
  </div>

  {{-- Pied officiel : montant arrêté en lettres, certification, trois signatures alignées. --}}
  <footer class="salary-statement-footer">
    <div class="salary-statement-amounts">
      <div>
        <span>Arrêté le présent état à la somme de :</span>
        <strong data-statement-words>{{ $netWords }}</strong>
        <small>(<span data-statement-net>{{ $money($netTotal) }}</span> FCFA)</small>
      </div>
      <div data-statement-visa>
        <span>Vu, vérifié, arrêté et liquidé le présent état à la somme de :</span>
        <strong data-statement-words>{{ $netWords }}</strong>
        <small>(<span data-statement-net>{{ $money($netTotal) }}</span> FCFA)</small>
      </div>
    </div>

    <div class="salary-statement-signatures">
      <div class="salary-statement-signatory">
        <span class="salary-statement-sign-role">Le signataire</span>
        <strong data-statement-sign="signataire">{{ $signataire }}</strong>
      </div>
      <div class="salary-statement-signatory">
        @if (! empty($statement['service_done']))
          <span class="salary-statement-sign-role salary-statement-service-done">Certifie les services faits</span>
          <strong data-statement-sign="ordonnateur">{{ $ordonnateur }}</strong>
        @endif
      </div>
      <div class="salary-statement-signatory" data-statement-visa>
        <span class="salary-statement-sign-role">Visa de l’ordonnateur de crédit</span>
        <strong data-statement-sign="ordonnateur">{{ $ordonnateur }}</strong>
      </div>
    </div>
  </footer>
</article>

@once
@push('scripts')
  <script>
    /*
     * Totaux, effectif et montant en lettres de l'état. refresh(doc, keep) ne garde que
     * les lignes dont la référence est dans keep (Set), ou toutes si keep est null.
     */
    window.SalaryStatement = (() => {
      const units = ['zéro', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf', 'dix',
        'onze', 'douze', 'treize', 'quatorze', 'quinze', 'seize', 'dix-sept', 'dix-huit', 'dix-neuf'];
      const tens = ['', 'dix', 'vingt', 'trente', 'quarante', 'cinquante', 'soixante', 'soixante', 'quatre-vingt', 'quatre-vingt'];

      // plural : « quatre-vingts » / « deux cents » seulement en fin de nombre ou devant million(s)/milliard(s).
      const below100 = (n, plural) => {
        if (n < 20) return units[n];
        const t = Math.floor(n / 10);
        const u = n % 10;
        if (t === 7 || t === 9) {
          return tens[t] + (t === 7 && u === 1 ? ' et ' : '-') + units[10 + u];
        }
        if (u === 0) return t === 8 && plural ? 'quatre-vingts' : tens[t];
        if (u === 1 && t < 8) return tens[t] + ' et un';
        return tens[t] + '-' + units[u];
      };
      const below1000 = (n, plural) => {
        const h = Math.floor(n / 100);
        const r = n % 100;
        if (h === 0) return below100(r, plural);
        const head = h === 1 ? 'cent' : units[h] + ' cent' + (r === 0 && plural ? 's' : '');
        return r === 0 ? head : head + ' ' + below100(r, plural);
      };
      const spell = (value) => {
        let n = Math.round(Math.abs(Number(value) || 0));
        if (n === 0) return 'zéro';
        const parts = [];
        const groups = [[1e9, 'milliard'], [1e6, 'million']];
        groups.forEach(([size, word]) => {
          const g = Math.floor(n / size);
          if (g > 0) parts.push(below1000(g, true) + ' ' + word + (g > 1 ? 's' : ''));
          n %= size;
        });
        const k = Math.floor(n / 1000);
        if (k > 0) parts.push(k === 1 ? 'mille' : below1000(k, false) + ' mille');
        n %= 1000;
        if (n > 0) parts.push(below1000(n, true));
        return parts.join(' ');
      };

      const money = (n) => new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 })
        .format(n).replace(/[  ]/g, ' ');

      const refresh = (doc, keep = null) => {
        const totals = {};
        let count = 0;
        let net = 0;
        doc.querySelectorAll('[data-statement-row]').forEach((row) => {
          const kept = !keep || keep.has(row.dataset.reference);
          row.hidden = !kept;
          if (!kept) return;
          count += 1;
          net += Number(row.dataset.net) || 0;
          const sequence = row.querySelector('[data-statement-sequence]');
          if (sequence) sequence.textContent = count;
          row.querySelectorAll('[data-amount-key]').forEach((cell) => {
            totals[cell.dataset.amountKey] = (totals[cell.dataset.amountKey] || 0) + (Number(cell.dataset.amount) || 0);
          });
        });
        doc.querySelectorAll('[data-total-key]').forEach((cell) => {
          cell.textContent = money(totals[cell.dataset.totalKey] || 0);
        });
        doc.querySelectorAll('[data-statement-count]').forEach((el) => { el.textContent = count; });
        doc.querySelectorAll('[data-statement-net]').forEach((el) => { el.textContent = money(net); });
        doc.querySelectorAll('[data-statement-words]').forEach((el) => {
          el.textContent = (spell(net) + ' francs').toUpperCase();
        });
      };

      document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-salary-statement="auto"]').forEach((doc) => refresh(doc));
      });

      return { refresh, spell };
    })();
  </script>
@endpush
@endonce
