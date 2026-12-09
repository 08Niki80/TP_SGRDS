<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Services\RattrapageService;

class Rattrapage extends BaseController
{
    protected RattrapageService $rattrapageService;
    protected Auth $authController;

    private const TYPES = [
        'MACHINE' => 'Machine',
        'ORAL'    => 'Oral',
        'PAPIER'  => 'Papier',
    ];

    public function __construct()
    {
        helper(['form']);

        $this->rattrapageService = new RattrapageService();
        $this->authController    = new Auth();

        session()->set('role', $this->rattrapageService->getRole());
    }

    private function checkAccess(bool $restrictEns = false)
    {
        if ($this->authController->isConnected()) {
            return redirect()->to('connecter')->with('error', 'Vous n\'êtes pas connecté.');
        }

        if ($restrictEns && $this->authController->isENS()) {
            return redirect()->to('rattrapage')->with('error', 'Vous n\'avez pas la permission d\'accéder à cette page.');
        }

        return null;
    }

    public function index()
    {
        if ($redirect = $this->checkAccess()) {
            return $redirect;
        }

        $perPage = max((int) ($this->request->getGet('perPage') ?? 10), 1);
        $filters = [
            'keyword'    => $this->request->getGet('keyword') ?? '',
            'resource'   => $this->request->getGet('resource') ?? '',
            'semester'   => $this->request->getGet('semester') ?? '',
            'teacher'    => $this->request->getGet('teacher') ?? '',
            'date_debut' => $this->request->getGet('date_debut') ?? '',
            'date_fin'   => $this->request->getGet('date_fin') ?? '',
        ];

        $data = $this->rattrapageService->getListeData($filters, $perPage);

        return view('rattrapage/index', $data);
    }

    public function ajout($idDs)
    {
        if ($redirect = $this->checkAccess(true)) {
            return $redirect;
        }

        $perPage = max((int) ($this->request->getGet('perPage') ?? 10), 1);
        $keyword = $this->request->getGet('keyword') ?? '';

        $data = $this->rattrapageService->getAjoutData($idDs, $perPage, $keyword);
        if (!$data) {
            return redirect()->to('ds')->with('error', 'DS non trouvé');
        }

        $data['types'] = self::TYPES;

        return view('rattrapage/ajout', $data);
    }

    public function save($idDs)
    {
        if ($redirect = $this->checkAccess(true)) {
            return $redirect;
        }

        $dsInfo = $this->rattrapageService->getDsDetails($idDs);
        if (!$dsInfo) {
            return redirect()->to('ds')->with('error', 'DS non trouvé');
        }

        $post     = $this->request->getPost();
        $perPage  = max((int) ($this->request->getGet('perPage') ?? 10), 1);
        $keyword  = $this->request->getGet('keyword') ?? '';
        $students = $this->rattrapageService->getStudentsByDs($idDs, $perPage, $keyword);

        $justifies = $post['justify'] ?? [];
        foreach ($students as $student) {
            if (!isset($justifies[$student['id']])) {
                $justifies[$student['id']] = 'off';
            }
        }
        $post['justify'] = $justifies;

        $rules = [
            'semester' => 'required|in_list[' . $dsInfo['semestre_code'] . ']',
            'resource' => 'required|in_list[' . $dsInfo['coderessource'] . ' ' . $dsInfo['nomressource'] . ']',
            'teacher'  => 'required|in_list[' . $dsInfo['enseignant_complet'] . ']',
            'date'     => 'required|valid_date',
            'hour'     => 'required|regex_match[/^(?:[01]\d|2[0-3]):[0-5]\d$/]',
            'type'     => 'required|in_list[MACHINE,PAPIER,ORAL]',
            'duration' => 'required|regex_match[/^(?:[01]\d|2[0-3]):[0-5]\d$/]',
            'room'     => 'required|alpha_numeric_space|max_length[3]|min_length[3]',
        ];

        $validation = \Config\Services::validation();
        $validation->setRules($rules);
        $isValid = $validation->run($post);

        foreach ($post['justify'] as $val) {
            if (!in_array($val, ['on', 'off'], true)) {
                $validation->setError('justify', 'Valeur invalide pour justify');
                $isValid = false;
                break;
            }
        }

        if (!$isValid) {
            return view('rattrapage/ajout', [
                'validation'    => $validation,
                'DSInformation' => array_merge($post, ['idDs' => $idDs]),
                'types'         => self::TYPES,
                'students'      => $students,
                'keyword'       => $keyword,
                'old_justify'   => $post['justify'],
            ]);
        }

        if (!$this->rattrapageService->creerRattrapage($idDs, $post, $dsInfo, $students)) {
            return redirect()->back()->withInput()->with('error', 'Erreur lors de la création du rattrapage');
        }

        return redirect()->to('rattrapage')->with('success', 'Rattrapage ajouté avec succès');
    }

    public function refuser($id)
    {
        if ($redirect = $this->checkAccess(true)) {
            return $redirect;
        }

        if (!$id) {
            return redirect()->to('rattrapage')->with('error', 'ID du rattrapage non spécifié');
        }

        if (!$this->rattrapageService->refuserRattrapage($id)) {
            return redirect()->to('rattrapage')->with('error', 'Rattrapage non trouvé');
        }

        return redirect()->to('rattrapage')->with('success', 'Rattrapage annulé avec succès.');
    }

    public function detail($id)
    {
        if ($redirect = $this->checkAccess()) {
            return $redirect;
        }

        $perPage = max((int) ($this->request->getGet('perPage') ?? 10), 1);
        $keyword = $this->request->getGet('keyword') ?? '';

        $data = $this->rattrapageService->getDetailData($id, $perPage, $keyword);
        if (!$data) {
            return redirect()->to('rattrapage')->with('error', 'Rattrapage non trouvé');
        }

        return view('rattrapage/detail', $data);
    }

    public function modifier($id)
    {
        if ($redirect = $this->checkAccess(true)) {
            return $redirect;
        }

        $perPage = max((int) ($this->request->getGet('perPage') ?? 10), 1);
        $keyword = $this->request->getGet('keyword') ?? '';

        $data = $this->rattrapageService->getModifierData($id, $perPage, $keyword);
        if (!$data) {
            return redirect()->to('rattrapage')->with('error', 'Rattrapage non trouvé');
        }

        $data['types']      = self::TYPES;
        $data['validation'] = \Config\Services::validation();

        return view('rattrapage/modifier', $data);
    }

    public function update($id)
    {
        if ($redirect = $this->checkAccess(true)) {
            return $redirect;
        }

        if (!$this->rattrapageService->findRattrapage($id)) {
            return redirect()->to('rattrapage')->with('error', 'Rattrapage non trouvé');
        }

        $rules = [
            'date'     => 'required|valid_date',
            'hour'     => 'required|regex_match[/^(?:[01]\d|2[0-3]):[0-5]\d$/]',
            'type'     => 'required|in_list[MACHINE,PAPIER,ORAL]',
            'duration' => 'required|regex_match[/^(?:[01]\d|2[0-3]):[0-5]\d$/]',
            'room'     => 'required|alpha_numeric|max_length[3]|min_length[3]',
        ];

        if (!$this->validate($rules)) {
            return view('rattrapage/modifier', [
                'rattrapage' => $this->rattrapageService->getRattrapageWithDetails($id),
                'types'      => self::TYPES,
                'validation' => $this->validator,
            ]);
        }

        $post      = $this->request->getPost();
        $rattrapes = $this->request->getPost('rattrape') ?? [];

        if (!$this->rattrapageService->modifierRattrapage($id, $post, $rattrapes)) {
            return redirect()->back()->withInput()->with('error', 'Erreur lors de la modification du rattrapage');
        }

        return redirect()->to('rattrapage/detail/' . $id)->with('success', 'Rattrapage modifié avec succès');
    }
}