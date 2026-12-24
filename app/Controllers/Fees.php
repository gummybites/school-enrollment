<?php

namespace App\Controllers;

class Fees extends BaseController
{
    private const AMOUNT = '/^\d{1,7}(\.\d{1,2})?$/';

    public function index()
    {
        $term = $this->activeTerm();
        $db   = db_connect();

        return view('fees/index', [
            'term'  => $term,
            'items' => $db->table('fee_items')->where('term_id', $term['id'])->orderBy('id')->get()->getResultArray(),
            'plans' => $db->table('payment_plans')->orderBy('id')->get()->getResultArray(),
        ]);
    }

    /** Updates existing amounts and optionally adds one item. Past assessments keep their own copy. */
    public function save()
    {
        $term    = $this->activeTerm();
        $db      = db_connect();
        $amounts = (array) $this->request->getPost('amount');
        $new     = trim((string) $this->request->getPost('new_name'));
        $errors  = [];

        foreach ($amounts as $amount) {
            if (! is_string($amount) || ! preg_match(self::AMOUNT, $amount)) {
                $errors[] = 'Amounts must be positive numbers with at most two decimals';
                break;
            }
        }
        if ($new !== '' && ! $this->validate([
            'new_name'   => 'max_length[80]',
            'new_basis'  => 'required|in_list[per_unit,per_lab_unit,fixed]',
            'new_amount' => ['label' => 'new amount', 'rules' => ['required', 'regex_match[' . self::AMOUNT . ']']],
        ])) {
            $errors = array_merge($errors, array_values($this->validator->getErrors()));
        }
        if ($new !== '' && $db->table('fee_items')->where(['term_id' => $term['id'], 'name' => $new])->countAllResults() > 0) {
            $errors[] = 'That fee already exists';
        }
        if ($errors !== []) {
            return $this->backWithErrors($errors);
        }

        $db->transStart();
        foreach ($amounts as $id => $amount) {
            $db->table('fee_items')->where(['id' => (int) $id, 'term_id' => $term['id']])->update(['amount' => $amount]);
        }
        if ($new !== '') {
            $db->table('fee_items')->insert([
                'term_id' => $term['id'], 'name' => $new,
                'basis'   => $this->request->getPost('new_basis'), 'amount' => $this->request->getPost('new_amount'),
            ]);
        }
        $db->transComplete();

        return redirect()->to('/fees')->with('message', 'Fees saved');
    }
}
