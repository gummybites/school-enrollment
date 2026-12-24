<?php

namespace App\Controllers;

use App\Models\SectionModel;
use App\Models\SubjectModel;

class Sections extends BaseController
{
    public function index()
    {
        $term = $this->activeTerm();

        return view('sections/index', ['term' => $term, 'sections' => (new SectionModel())->forTerm((int) $term['id'])]);
    }

    public function form(?int $id = null)
    {
        return view('sections/form', [
            'section'  => $id === null ? null : $this->notFoundUnless((new SectionModel())->find($id)),
            'subjects' => (new SubjectModel())->orderBy('code')->findAll(),
        ]);
    }

    public function save(?int $id = null)
    {
        $model = new SectionModel();
        if ($id !== null) {
            $this->notFoundUnless($model->find($id));
        }

        $data = ['term_id' => $this->activeTerm()['id']];

        foreach (['subject_id', 'code', 'instructor', 'start_time', 'end_time', 'room', 'capacity'] as $field) {
            $data[$field] = trim((string) $this->request->getPost($field));
        }
        // Keep the days in week order and ignore anything that is not a day.
        $data['days'] = implode(',', array_intersect(SectionModel::DAYS, (array) $this->request->getPost('days')));

        $errors = $model->saveSection($id, $data);

        return $errors === []
            ? redirect()->to('/sections')->with('message', 'Section saved')
            : $this->backWithErrors($errors);
    }
}
