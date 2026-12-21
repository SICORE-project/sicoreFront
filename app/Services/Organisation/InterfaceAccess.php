<?php

namespace App\Services\Organisation;

use App\Http\Middleware\EnsureSicorePermission;
use Illuminate\Support\Str;

class InterfaceAccess
{
    public function isDecpc(): bool
    {
        return in_array($this->role(), ['agent_decpc', 'decpc'], true);
    }

    public function isIa(): bool
    {
        return $this->role() === 'gestionnaire_ia';
    }

    public function isDrh(): bool
    {
        return in_array($this->role(), ['agent_drh', 'drh', 'directeur_des_ressources_humaines'], true);
    }

    public function isTeacher(): bool
    {
        return $this->role() === 'enseignant';
    }

    public function isSuperAdmin(): bool
    {
        return in_array($this->role(), ['super_admin', 'super_administrateur'], true);
    }

    public function isAdmin(): bool
    {
        return in_array($this->role(), ['admin', 'administrateur', 'super_admin', 'super_administrateur'], true);
    }

    private function role(): string
    {
        return Str::slug((string) (session('sicore_user.role_slug') ?: session('sicore_user.role', '')), '_');
    }

    public function usesPermissions(): bool
    {
        // Les anciennes sessions sans catalogue conservent leur fonctionnement jusqu'à reconnexion.
        return ! $this->isAdmin() && ($this->isIa() || $this->isDrh() || $this->isDecpc() || session()->has('sicore_user.permissions') || session()->has('sicore_permissions'));
    }

    public function allows(string $permission): bool
    {
        if (! $this->usesPermissions()) return true;

        $permissions = array_merge([$permission], config('interface-permissions.aliases', [])[$permission] ?? []);
        return collect($permissions)->contains(fn ($slug) => app(EnsureSicorePermission::class)->allows(request(), $slug));
    }

    /**
     * Permission présente dans la session, y compris pour l'administrateur
     * (allows() laisse tout passer pour lui). Le super administrateur a tout.
     */
    public function can(string $permission): bool
    {
        if ($this->isSuperAdmin()) return true;

        $permissions = array_merge([$permission], config('interface-permissions.aliases', [])[$permission] ?? []);
        return collect($permissions)->contains(fn ($slug) => app(EnsureSicorePermission::class)->allows(request(), $slug));
    }

    public function permissionsForRoute(string $route): array
    {
        $explicit = config('interface-permissions.routes', []);
        if (isset($explicit[$route])) return array_unique([$route, ...(array) $explicit[$route]]);

        if ($route === 'utilisateurs.directions.store') return ['parametrage.lieux_service.manage'];
        $teacherRoutes = [
            'enseignants.legacy.index' => ['enseignants.read', 'personnel.consulter'],
            'enseignants.legacy.create' => ['enseignants.create', 'personnel.creer'],
            'enseignants.import.template' => ['enseignants.create', 'personnel.creer'],
            'enseignants.import.store' => ['enseignants.create', 'personnel.creer'],
            'enseignants.check-identity' => ['enseignants.create', 'enseignants.update'],
            'enseignants.iefs' => ['enseignants.read', 'personnel.consulter'],
            'enseignants.etablissements' => ['enseignants.read', 'personnel.consulter'],
            'enseignants.referentiels.store' => ['parametrage.modifier'],
            'enseignants.disciplines.store' => ['enseignants.disciplines.associer'],
            'enseignants.retraites' => ['enseignants.read', 'personnel.consulter'],
            'enseignants.retraites.declare' => ['enseignants.update', 'personnel.modifier'],
            'enseignants.statuts.index' => ['enseignants.read', 'personnel.consulter'],
        ];
        if (isset($teacherRoutes[$route])) return [$route, ...$teacherRoutes[$route]];

        foreach (array_merge(['enseignants' => 'enseignants'], config('interface-permissions.resources', [])) as $prefix => $resource) {
            if ($route !== $prefix && ! str_starts_with($route, $prefix.'.')) continue;
            $suffix = $route === $prefix ? 'index' : substr($route, strlen($prefix) + 1);
            $action = match ($suffix) {
                'index', 'show', 'permissions' => 'read',
                'create', 'store', 'check-email' => 'create',
                'edit', 'update', 'status', 'toggle-status', 'syncPermissions' => 'update',
                'destroy' => 'delete',
                default => null,
            };
            if ($action === null) return [$route];
            $permissions = [$route, $resource.'.'.$action];
            if ($action !== 'read' && $resource !== 'enseignants') $permissions[] = $resource.'.manage';
            if ($resource === 'enseignants') {
                $permissions[] = 'personnel.'.['read' => 'consulter', 'create' => 'creer', 'update' => 'modifier', 'delete' => 'supprimer'][$action];
            }
            return array_unique($permissions);
        }

        // Les autres écrans utilisent leur permission explicite, sans joker de module.
        return $route === '' ? [] : [$route];
    }

    public function allowsRoute(string $route): bool
    {
        if ($this->isTeacher()) {
            return in_array($route, ['dashboard', 'logout', 'teacher.profile', 'teacher.payslips', 'teacher.pdf'], true)
                || str_starts_with($route, 'indemnites.mes-pieces');
        }
        if ($this->isDecpc() && ! in_array($route, ['dashboard', 'logout'], true)
            && ! app(OrganisationContext::class)->isScoped()) return false;

        if ($this->isDecpc()) {
            return match (true) {
                in_array($route, ['dashboard', 'logout'], true) => true,
                str_starts_with($route, 'indemnites.convocations') => $this->allows('convocations.read'),
                str_starts_with($route, 'indemnites.pieces-justificatives') => $this->allows('pieces.read'),
                default => false,
            };
        }

        if ($this->isIa()) {
            if (in_array($route, ['ia.teachers.create', 'ia.teachers.submit'], true)) return $this->allows('enseignants.create');
            if (in_array($route, ['ia.teachers.submissions', 'enseignants.iefs', 'enseignants.etablissements', 'enseignants.check-identity'], true)) return $this->allows('enseignants.read');
            if (in_array($route, ['dashboard', 'logout'], true)) return true;
            if ($route === 'enseignants.import.template') return $this->allows('enseignants.read');
            if ($route === 'enseignants.import.store') return $this->allows('enseignants.create');
            $permission = match ($route) {
                'enseignants.index', 'enseignants.legacy.index', 'ia.teachers.show', 'ia.structure', 'ia.iefs', 'enseignants.retraites' => 'enseignants.read',
                'enseignants.retraites.declare' => 'enseignants.update',
                'paie.montants-engages-banque', 'paie.edition-salaires-banque', 'paie.elements-saisie-dashboard', 'paie.recap-elements-corps', 'paie.cumul-enseignants-ief', 'paie.effectifs-corps', 'paie.non-generee', 'paie.edition-enseignants', 'paie.edition-fonctionnaires', 'paie.mutuelles-sante', 'paie.situation-affectations', 'paie.prime-scolaire', 'paie.reliquats', 'paie.double-flux', 'paie.directeurs-interim', 'paie.heures-supplementaires-interim',
                'paie.bulletins', 'paie.travaux-periodiques', 'ia.payroll.show' => 'paie.bulletins.read',
                'paie.edition' => 'paie.edition.read',
                'paie.sommes-percues' => 'paie.sommes_percues.read',
                'paie.etat-salaires' => 'paie.etat_salaires.read',
                'paie.cotisations-sociales' => 'paie.cotisations.read',
                'paie.generee-ief' => 'paie.effectifs_ief.read',
                'paie.recap-banque' => 'paie.recap_banque.read',
                'paie.etats-presence' => 'paie.jours_travailles.read',
                'paie.avance-tabaski' => 'paie.avance_tabaski.read',
                'paie.retenue-tabaski' => 'paie.retenue_tabaski.read',
                'paie.retenues-rappel' => 'paie.retenue_rappel.read',
                'paie.exemptions' => 'paie.exemptions.read',
                'paie.fermeture-periode' => 'paie.cloture.read',
                'ia.payroll.export' => 'paie.bulletins.export',
                default => null,
            };
            if ($permission) return $this->allows($permission);
            if (! str_starts_with($route, 'recruitment.')) return false;
        }
        if (! $this->usesPermissions() || in_array($route, ['dashboard', 'logout'], true)) return true;

        if (str_starts_with($route, 'enseignants.')) {
            if (! $this->allows('personnel.consulter')) return false;
            // La liste s'ouvre même sans périmètre ; son contrôleur ne charge alors aucune donnée.
            if ($this->isDrh() && ! app(OrganisationContext::class)->isScoped()
                && ! in_array($route, ['enseignants.index', 'enseignants.legacy.index'], true)) return false;
        }

        return collect($this->permissionsForRoute($route))->contains(fn ($permission) => $this->allows($permission));
    }

    public function navigation(array $items): array
    {
        if ($this->isTeacher()) {
            $links = [
                ['type'=>'link', 'label'=>'Tableau de bord', 'icon'=>'fa-solid fa-gauge-high', 'route'=>'dashboard'],
                ['type'=>'link', 'label'=>'Mes informations', 'icon'=>'fa-solid fa-user', 'route'=>'teacher.profile'],
                ['type'=>'link', 'label'=>'Mes bulletins de salaire', 'icon'=>'fa-solid fa-file-invoice', 'route'=>'teacher.payslips'],
            ];
            if (session('sicore_user.enseignant_id') && $this->allows('mes_pieces.read')) {
                $links[] = ['type'=>'link', 'label'=>'Mes pièces', 'icon'=>'fa-solid fa-folder-open', 'route'=>'indemnites.mes-pieces'];
            }
            return $links;
        }
        if (! $this->usesPermissions()) {
            return $this->isAdmin() && ! $this->isSuperAdmin() ? $this->adminNavigation($items) : $items;
        }

        $visible = [];
        foreach ($items as $item) {
            if ($this->isDrh() && ($item['route'] ?? '') === 'enseignants.index') continue;
            if (isset($item['links'])) {
                $item['links'] = $this->navigation($item['links']);
                if ($item['links'] === []) continue;
            } elseif (! $this->allowsRoute($item['route'] ?? '')) {
                continue;
            }
            $visible[] = $item;
        }
        return $visible;
    }

    /**
     * Menu de l'administrateur : on retire les liens dont la permission explicite
     * (config/interface-permissions.php) n'est pas dans sa session, par exemple « Permissions ».
     */
    private function adminNavigation(array $items): array
    {
        if (! session()->has('sicore_user.permissions') && ! session()->has('sicore_permissions')) return $items;

        $explicit = config('interface-permissions.routes', []);
        $visible = [];
        foreach ($items as $item) {
            if (isset($item['links'])) {
                $item['links'] = $this->adminNavigation($item['links']);
                if ($item['links'] === []) continue;
            } elseif (isset($explicit[$item['route'] ?? '']) && ! $this->can($explicit[$item['route']])) {
                continue;
            }
            $visible[] = $item;
        }
        return $visible;
    }
}
