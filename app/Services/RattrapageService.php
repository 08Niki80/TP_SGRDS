<?php

namespace App\Services;

use App\Controllers\MailController;
use App\Models\AbsenceModel;
use App\Models\DsModel;
use App\Models\EnseignantModel;
use App\Models\EtudiantModel;
use App\Models\RattrapageModel;
use App\Models\RessourceModel;
use App\Models\SemestreModel;

class RattrapageService
{
    protected RattrapageModel $rattrapageModel;
    protected DsModel $dsModel;
    protected EnseignantModel $teacherModel;
    protected EtudiantModel $etudiantModel;
    protected SemestreModel $semestreModel;
    protected RessourceModel $resourceModel;
    protected AbsenceModel $absenceModel;
    protected MailController $emailControl;

    public function __construct()
    {
        $this->rattrapageModel = new RattrapageModel();
        $this->dsModel         = new DsModel();
        $this->teacherModel    = new EnseignantModel();
        $this->etudiantModel   = new EtudiantModel();
        $this->semestreModel   = new SemestreModel();
        $this->resourceModel   = new RessourceModel();
        $this->absenceModel    = new AbsenceModel();
        $this->emailControl    = new MailController();
    }

    public function getRole()
    {
        return $this->teacherModel->getRole();
    }

    public function getListeData(array $filters, int $perPage): array
    {
        $this->rattrapageModel->updateEtatByDate();

        return [
            'rattrapagesList' => $this->rattrapageModel->getPaginatedRattrapages($perPage, $filters),
            'pager'           => $this->rattrapageModel->pager,
            'filters'         => $filters,
            'semesters'       => $this->semestreModel->getAllSemestersForDropdown(),
            'resources'       => $this->resourceModel->getAllResourcesForDropdown(),
            'teachers'        => $this->teacherModel->getAllTeachersForDropdown(),
        ];
    }

    public function getDsDetails($idDs): ?array
    {
        return $this->dsModel->getDsWithDetails($idDs) ?: null;
    }

    public function getAjoutData($idDs, int $perPage, string $keyword): ?array
    {
        $ds = $this->getDsDetails($idDs);
        if (!$ds) {
            return null;
        }

        return [
            'DSInformation' => [
                'idDs'           => $ds['id_ds'],
                'codeEnseignant' => $ds['enseignant_code'],
                'semester'       => $ds['semestre_code'],
                'resource'       => $ds['code_ressource'] . ' ' . $ds['nom_ressource'],
                'teacher'        => $ds['enseignant_complet'],
                'date'           => $ds['date_ds'],
                'type'           => $ds['type_exam'],
                'duration'       => $ds['duree_minutes'],
            ],
            'students' => $this->etudiantModel->getPaginatedStudentsByDSiD($idDs, $perPage, $keyword),
            'pager'    => $this->etudiantModel->pager,
            'keyword'  => $keyword,
        ];
    }

    public function getStudentsByDs($idDs, int $perPage, ?string $keyword): array
    {
        return $this->etudiantModel->getPaginatedStudentsByDSiD($idDs, $perPage, $keyword);
    }

    public function creerRattrapage($idDs, array $post, array $dsInfo, array $students): bool
    {
        // le lien avec le DS se fait par ds.id_rattrapage (mis à jour après l'insertion)
        $data = [
            'id_semestre'     => $dsInfo['id_semestre'],
            'code_enseignant' => $post['codeEnseignant'],
            'date_rattrapage' => $post['date'],
            'duree_minutes'   => $this->dureeEnMinutes($post['duration']),
            'heure_debut'     => $post['hour'],
            'etat'            => 'PREVU',
            'type_exam'       => $post['type'],
            'salle'           => $post['room'],
        ];

        $rattrapageId = $this->rattrapageModel->creerRattrapage($data);
        if (!$rattrapageId) {
            return false;
        }

        // rattacher le DS à son rattrapage
        $this->dsModel->majDs($idDs, ['id_rattrapage' => $rattrapageId]);

        $this->dsModel->setEtat($idDs, 'PREVU');

        foreach ($students as $student) {
            $codeEtudiant = $student['id'];
            $justified    = ($post['justify'][$codeEtudiant] === 'on') ? 1 : 0;

            $this->absenceModel->markForMakeup((int) $idDs, $codeEtudiant, $justified);

            if ($justified === 1) {
                $message = "<p>Bonjour {$student['prenom']} {$student['nom']},</p>"
                    . "<p>Un rattrapage a été programmé pour le DS initialement prévu le {$dsInfo['date_ds']}.</p>"
                    . "<p><b>Détails du rattrapage :</b><br>"
                    . "Date : {$post['date']}<br>"
                    . "Heure : {$post['hour']}<br>"
                    . "Durée : {$post['duration']}<br>"
                    . "Salle : {$post['room']}<br>"
                    . "Type : {$post['type']}</p>"
                    . "<p>Veuillez vous présenter à l'heure indiquée.</p>"
                    . "<p>Cordialement,<br>L'équipe MySGRDS</p>";

                $this->emailControl->sendMail($student['email'], 'Nouveau Rattrapage le ' . $post['date'], $message);
            }
        }

        return true;
    }

    public function refuserRattrapage($id): bool
    {
        if (!$this->rattrapageModel->find($id)) {
            return false;
        }

        $this->rattrapageModel->updateEtat($id, 'REFUSE');
        $rattrapage = $this->rattrapageModel->getRattrapageWithDetails($id);
        $students   = $this->etudiantModel->getPaginatedStudentsByDSiD($rattrapage['id_ds'], 1000, null);

        foreach ($students as $student) {
            $this->absenceModel->markForMakeup($rattrapage['id_ds'], $student['id'], 0);

            $message = "<p>Bonjour {$student['prenom']} {$student['nom']},</p>"
                . "<p>Le rattrapage initialement prévu le {$rattrapage['date_rattrapage']} pour le DS du {$rattrapage['date_ds']} a été annulé.</p>"
                . "<p>Cordialement,<br>L'équipe MySGRDS</p>";

            $this->emailControl->sendMail(
                $student['email'],
                'Rattrapage ANNULÉ pour le DS du ' . $rattrapage['date_ds'],
                $message
            );
        }

        return true;
    }

    public function getDetailData($id, int $perPage, string $keyword): ?array
    {
        $rattrapage = $this->rattrapageModel->getRattrapageWithDetails($id);
        if (!$rattrapage) {
            return null;
        }

        return [
            'rattrapage' => $rattrapage,
            'students'   => $this->etudiantModel->getPaginatedAbsentStudentsAndRattrapeByDSiD($rattrapage['id_ds'], $perPage, $keyword),
            'pager'      => $this->etudiantModel->pager,
            'keyword'    => $keyword,
        ];
    }

    public function getModifierData($id, int $perPage, string $keyword): ?array
    {
        $rattrapage = $this->rattrapageModel->getRattrapageWithDetails($id);
        if (!$rattrapage) {
            return null;
        }

        return [
            'rattrapage' => $rattrapage,
            'students'   => $this->etudiantModel->getPaginatedStudentsByDSiD($rattrapage['id_ds'], $perPage, $keyword),
            'pager'      => $this->etudiantModel->pager,
            'keyword'    => $keyword,
        ];
    }

    public function findRattrapage($id): ?array
    {
        return $this->rattrapageModel->find($id) ?: null;
    }

    public function getRattrapageWithDetails($id): ?array
    {
        return $this->rattrapageModel->getRattrapageWithDetails($id) ?: null;
    }

    public function modifierRattrapage($id, array $post, array $rattrapes): bool
    {
        $rattrapageData = [
            'date_rattrapage' => $post['date'],
            'duree_minutes'   => $this->dureeEnMinutes($post['duration']),
            'heure_debut'     => $post['hour'],
            'salle'           => $post['room'],
            'type_exam'       => $post['type'],
        ];

        if (!$this->rattrapageModel->majRattrapage($id, $rattrapageData)) {
            return false;
        }

        $this->rattrapageModel->updateEtat($id, 'PREVU');

        $rattrapage = $this->rattrapageModel->getRattrapageWithDetails($id);
        $students   = $this->etudiantModel->getPaginatedStudentsByDSiD($rattrapage['id_ds'], 1000, null);

        foreach ($students as $student) {
            $codeEtudiant = $student['id'];
            $rattrape     = isset($rattrapes[$codeEtudiant]) ? 1 : 0;

            $this->absenceModel->markForMakeup($rattrapage['id_ds'], $codeEtudiant, $rattrape);

            $message = "<p>Bonjour {$student['prenom']} {$student['nom']},</p>"
                . "<p>Le rattrapage initialement prévu a été modifié. Voici les nouveaux détails :</p>"
                . "<p><b>Détails du rattrapage :</b><br>"
                . "Ressource : {$rattrapage['code_ressource']} {$rattrapage['nom_ressource']}<br>"
                . "Date : {$post['date']}<br>"
                . "Heure : {$post['hour']}<br>"
                . "Durée : {$post['duration']}<br>"
                . "Salle : {$post['room']}<br>"
                . "Type : {$post['type']}</p>"
                . "<p>Veuillez vous présenter à l'heure indiquée.</p>"
                . "<p>Cordialement,<br>L'équipe MySGRDS</p>";

            $this->emailControl->sendMail($student['email'], 'Modification Rattrapage le ' . $post['date'], $message);
        }

        return true;
    }

    private function dureeEnMinutes(string $duration): int
    {
        [$heures, $minutes] = explode(':', $duration);
        return ((int) $heures * 60) + (int) $minutes;
    }
}