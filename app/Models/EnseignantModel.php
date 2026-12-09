<?php

namespace App\Models;

use CodeIgniter\Model;

class EnseignantModel extends Model
{
    protected $table      = 'enseignant';
    protected $primaryKey = 'code_enseignant';

    protected $useAutoIncrement = false;

    protected $returnType     = 'array';
    protected $useSoftDeletes = false;

    protected $allowedFields = [
        'code_enseignant',
        'nom',
        'prenom',
        'email',
        'password',
        'fonction',
        'reset_token',
        'reset_expires',
    ];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;

    // Dates
    protected $useTimestamps = false;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    // Validation
    protected $validationRules      = [];
    protected $validationMessages   = [];
    protected $skipValidation       = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert   = [];
    protected $afterInsert    = [];
    protected $beforeUpdate   = [];
    protected $afterUpdate    = [];
    protected $beforeFind     = [];
    protected $afterFind      = [];
    protected $beforeDelete   = [];
    protected $afterDelete    = [];

    public function getAll()
    {
        return $this->orderBy('nom', 'ASC')->orderBy('prenom', 'ASC')->findAll();
    }

    public function getEnseignant($codeEnseignant)
    {
        return $this->find($codeEnseignant);
    }

    public function getByEmail($email)
    {
        return $this->where('email', $email)->first();
    }

    public function getByResetToken($token)
    {
        return $this->where('reset_token', $token)->first();
    }

    public function creerEnseignant($data)
    {
        return $this->insert($data);
    }

    public function majEnseignant($codeEnseignant, $data)
    {
        return $this->update($codeEnseignant, $data);
    }

    public function supprimerEnseignant($codeEnseignant)
    {
        return $this->delete($codeEnseignant);
    }

    // -------------------------------------------------------------------
    //  Méthodes reprises de l'ancien TeachersModel
    //  (seuls les noms de colonnes ont été adaptés au nouveau schéma)
    // -------------------------------------------------------------------

    public function getAllTeachersByResources($resourceId)
    {
        return $this->select('enseignant.code_enseignant, enseignant.nom')
                    ->join('ds d', 'd.code_enseignant = enseignant.code_enseignant')
                    ->where('d.code_ressource', $resourceId)
                    ->findAll();
    }

    public function getRole()
    {
        $fonction = session()->get('code');

        return $this->select('fonction')
                    ->where('code_enseignant', $fonction)
                    ->findAll();
    }

    /**
     * Récupère tous les professeurs pour un dropdown
     * (clé = code, comme getTeachersByResourceForDropdown : deux enseignants peuvent avoir le même nom)
     */
    public function getAllTeachersForDropdown(): array
    {
        $teachers = $this->select('code_enseignant, nom, prenom')->orderBy('nom', 'ASC')->findAll();
        $dropdown = [];
        foreach ($teachers as $teacher) {
            $dropdown[$teacher['code_enseignant']] = $teacher['prenom'] . ' ' . $teacher['nom'];
        }
        return $dropdown;
    }

    /**
     * Récupère tous les noms de professeurs pour la validation
     */
    public function getAllTeacherNames(): array
    {
        $teachers = $this->select('nom')->findAll();
        return array_column($teachers, 'nom');
    }

    /**
     * Récupère le code d'un professeur par son nom
     */
    public function getCodeByName(string $name): ?string
    {
        $teacher = $this->where('nom', $name)->first();
        return $teacher ? $teacher['code_enseignant'] : null;
    }

    /**
     * Récupère les professeurs par ressource pour un dropdown
     */
    public function getTeachersByResourceForDropdown(string $resourceCode): array
    {
        $teachers = $this->getTeachersByResourceCode($resourceCode);

        if (empty($teachers)) {
            return $this->getAllTeachersForDropdown();
        }

        $dropdown = [];
        foreach ($teachers as $teacher) {
            $dropdown[$teacher['code_enseignant']] = $teacher['prenom'] . ' ' . $teacher['nom'];
        }
        return $dropdown;
    }

    /**
     * Récupère les professeurs par ressource pour AJAX
     */
    public function getTeachersByResourceForAjax(string $resourceCode): array
    {
        $teachers = $this->getAllTeachersByResources($resourceCode);

        if (empty($teachers)) {
            $teachers = $this->findAll();
        }

        $result = [];
        foreach ($teachers as $teacher) {
            $result[] = [
                'nom' => $teacher['nom'],
                'prenom' => $teacher['prenom'] ?? '',
                'fullname' => ($teacher['prenom'] ?? '') . ' ' . $teacher['nom']
            ];
        }
        return $result;
    }

    public function getEmailByCode(string $code): ?string
    {
        $teacher = $this->where('code_enseignant', $code)->first();
        return $teacher ? $teacher['email'] : null;
    }

    public function getTeachersByResourceCode(string $resourceCode): array
    {
        return $this->select('enseignant.code_enseignant, enseignant.nom, enseignant.prenom')
                    ->join('enseignant_ressource er', 'er.code_enseignant = enseignant.code_enseignant')
                    ->where('er.code_ressource', $resourceCode)
                    ->findAll();
    }

    public function getResourcesByTeacher(string $teacherCode): array
    {
        $builder = $this->db->table('enseignant_ressource');
        $builder->select('ressource.code_ressource, ressource.nom_ressource');
        $builder->join('ressource', 'ressource.code_ressource = enseignant_ressource.code_ressource');
        $builder->where('enseignant_ressource.code_enseignant', $teacherCode);

        return $builder->get()->getResultArray();
    }

    public function addResourceToTeacher(string $teacherCode, string $resourceCode): bool
    {
        return $this->db->table('enseignant_ressource')->insert([
            'code_enseignant' => $teacherCode,
            'code_ressource' => $resourceCode,
        ]);
    }

    public function removeResourceFromTeacher(string $teacherCode, string $resourceCode): bool
    {
        return $this->db->table('enseignant_ressource')
            ->where('code_enseignant', $teacherCode)
            ->where('code_ressource', $resourceCode)
            ->delete();
    }

    public function getResourcesByTeacherGroupedBySemester(string $teacherCode): array
    {
        $builder = $this->db->table('enseignant_ressource er');
        $builder->select('semestre.code_semestre as semestre_code, ressource.code_ressource, ressource.nom_ressource');
        $builder->join('ressource', 'ressource.code_ressource = er.code_ressource');
        $builder->join('ds', 'ds.code_ressource = ressource.code_ressource'); // pour lier ressource à semestre via DS
        $builder->join('semestre', 'semestre.id_semestre = ds.id_semestre');
        $builder->where('er.code_enseignant', $teacherCode);
        $builder->orderBy('semestre.code_semestre', 'ASC');
        $builder->orderBy('ressource.code_ressource', 'ASC');

        $resources = $builder->get()->getResultArray();

        // Regrouper par semestre
        $grouped = [];
        foreach ($resources as $res) {
            $grouped[$res['semestre_code']][] = $res;
        }

        return $grouped;
    }

    public function getAllTeacherCodes(): array
    {
        $teachers = $this->select('code_enseignant')->findAll();
        return array_column($teachers, 'code_enseignant');
    }
}