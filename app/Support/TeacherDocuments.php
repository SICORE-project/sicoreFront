<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

/**
 * Pièces justificatives du dossier enseignant, côté front.
 * Même liste de types et mêmes limites que le back (App\Models\Personnel\EnseignantDocument) :
 * modifier les deux ensemble.
 */
class TeacherDocuments
{
    public const TYPES = [
        'cni' => 'Carte d’identité',
        'diplome' => 'Diplôme',
        'acte_nomination' => 'Arrêté, contrat ou acte de nomination',
        'prise_service' => 'Certificat de prise de service',
        'rib' => 'RIB ou attestation bancaire',
        'acte_mariage' => 'Acte ou certificat de mariage',
        'extrait_naissance' => 'Extrait de naissance (enfant)',
        'autre' => 'Autre pièce',
    ];

    public const MIMES = ['pdf', 'jpg', 'jpeg', 'png'];

    public const MAX_KO = 5120;

    public const MAX_PAR_ENVOI = 10;

    /** Lignes du formulaire réellement remplies (type ou fichier) ; les lignes vides sont ignorées. */
    public static function fromRequest(Request $request): array
    {
        $types = (array) $request->input('documents', []);
        $files = (array) $request->file('documents', []);
        $rows = [];
        foreach (array_unique(array_merge(array_keys($types), array_keys($files))) as $index) {
            $type = is_array($types[$index] ?? null) ? ($types[$index]['type'] ?? null) : null;
            $file = is_array($files[$index] ?? null) ? ($files[$index]['fichier'] ?? null) : null;
            if ($file === null && blank($type)) {
                continue;
            }
            $rows[] = ['type' => $type, 'fichier' => $file instanceof UploadedFile ? $file : null];
        }

        return $rows;
    }

    /** Valide les pièces avant tout appel à l'API ; erreurs rattachées à « documents ». */
    public static function validate(Request $request): array
    {
        $rows = self::fromRequest($request);
        validator(['documents' => $rows], [
            'documents' => ['array', 'max:'.self::MAX_PAR_ENVOI],
            'documents.*.type' => ['required', Rule::in(array_keys(self::TYPES))],
            'documents.*.fichier' => ['required', 'file', 'mimes:'.implode(',', self::MIMES), 'max:'.self::MAX_KO],
        ], [
            'documents.max' => 'Dix pièces justificatives au maximum par enregistrement.',
            'documents.*.type.required' => 'Pièces justificatives : choisissez le type de chaque pièce.',
            'documents.*.type.in' => 'Pièces justificatives : type de pièce inconnu.',
            'documents.*.fichier.required' => 'Pièces justificatives : choisissez le fichier de chaque pièce.',
            'documents.*.fichier.file' => 'Pièces justificatives : un fichier n’a pas pu être reçu.',
            'documents.*.fichier.mimes' => 'Pièces justificatives : formats acceptés PDF, JPG ou PNG.',
            'documents.*.fichier.max' => 'Pièces justificatives : 5 Mo au maximum par fichier.',
        ])->validate();

        return $rows;
    }

    public static function accept(): string
    {
        return '.pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png';
    }
}
