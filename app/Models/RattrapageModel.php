<?php

namespace App\Models;

use CodeIgniter\Model;

class RattrapageModel extends Model
{
    protected $table      = 'rattrapage';
    protected $primaryKey = 'id_rattrapage';

    protected $useAutoIncrement = true;

    protected $returnType     = 'array';
    protected $useSoftDeletes = false;

    protected $allowedFields = [
        'date_rattrapage',
        'heure_debut',
        'duree_minutes',
        'salle',
        'type_exam',
        'etat',
        'date_creation',
        'id_semestre',
        'code_enseignant',
    ];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;

    // Dates
    protected $useTimestamps = false;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'date_creation';
    protected $updatedField  = '';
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
        return $this->orderBy('date_rattrapage', 'DESC')->findAll();
    }

    public function getRattrapage($idRattrapage)
    {
        return $this->find($idRattrapage);
    }

    public function getBySemestre($idSemestre)
    {
        return $this->where('id_semestre', $idSemestre)->orderBy('date_rattrapage', 'DESC')->findAll();
    }

    public function getByEnseignant($codeEnseignant)
    {
        return $this->where('code_enseignant', $codeEnseignant)->orderBy('date_rattrapage', 'DESC')->findAll();
    }

    public function getByEtat($etat)
    {
        return $this->where('etat', $etat)->orderBy('date_rattrapage', 'ASC')->findAll();
    }

    public function creerRattrapage($data)
    {
        return $this->insert($data);
    }

    public function majRattrapage($idRattrapage, $data)
    {
        return $this->update($idRattrapage, $data);
    }

    public function supprimerRattrapage($idRattrapage)
    {
        return $this->delete($idRattrapage);
    }
}