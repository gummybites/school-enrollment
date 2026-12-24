<?php

namespace App\Controllers;

use App\Models\SubjectModel;

class Subjects extends BaseController
{
    public function index()
    {
        return view('subjects/index', ['subjects' => (new SubjectModel())->withPrerequisites()]);
    }

    public function form(?int $id = null)
    {
        $model = new SubjectModel();

        return view('subjects/form', [
            'subject'  => $id === null ? null : $this->notFoundUnless($model->find($id)),
            'selected' => $id === null ? [] : ($model->graph()[$id] ?? []),
            'others'   => $model->where('id !=', $id ?? 0)->orderBy('code')->findAll(),
        ]);
    }

    public function save(?int $id = null)
    {
        $model = new SubjectModel();
        if ($id !== null) {
            $this->notFoundUnless($model->find($id));
        }

        $data = [];

        foreach (['code', 'title', 'units', 'lab_units'] as $field) {
            $data[$field] = trim((string) $this->request->getPost($field));
        }
        $prerequisites = array_map('intval', (array) $this->request->getPost('prerequisites'));

        [$saved, $errors] = $model->saveWithPrerequisites($id, $data, array_values(array_filter($prerequisites)));

        return $saved === null
            ? $this->backWithErrors($errors)
            : redirect()->to('/subjects')->with('message', 'Subject saved');
    }
}
