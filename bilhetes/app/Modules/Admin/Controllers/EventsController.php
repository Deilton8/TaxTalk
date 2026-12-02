<?php
namespace App\Modules\Admin\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Request;
use App\Modules\Events\Models\Event;
use App\Modules\Events\Models\TicketType;

class EventsController extends Controller
{
    public function index(Request $req, array $params)
    {
        $this->view('Admin::events', ['events' => Event::listAdmin(), 'title' => 'Eventos', 'active' => 'events'], 'layouts/admin');
    }

    public function form(Request $req, array $params)
    {
        $id = isset($params['id']) ? (int) $params['id'] : 0;
        $ev = $id > 0 ? Event::find($id) : null;
        if ($id > 0 && !$ev) {
            $this->notFound('Evento não encontrado.');
        }
        $types = $ev ? TicketType::forEvent($id, false) : [];
        $editType = null;
        $tq = $req->input('tipo');
        if ($ev && $tq !== '') {
            $editType = $tq === 'novo' ? ['id' => 0] : TicketType::find((int) $tq);
            if ($editType && isset($editType['event_id']) && (int) $editType['event_id'] !== $id) {
                $editType = null;
            }
        }
        $this->view('Admin::event_form', [
            'ev' => $ev, 'types' => $types, 'editType' => $editType, 'statuses' => Event::statuses(),
            'title' => $ev ? 'Editar evento' : 'Novo evento', 'active' => 'events',
        ], 'layouts/admin');
    }

    /** Guarda a imagem de capa. Devolve [nome|null, erro]. */
    private function handleImage($current)
    {
        if (empty($_FILES['image']) || !is_array($_FILES['image']) || (int) $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE) {
            return [$current, ''];
        }
        $f = $_FILES['image'];
        if ((int) $f['error'] !== UPLOAD_ERR_OK) {
            return [$current, 'Não foi possível enviar a imagem (erro ' . (int) $f['error'] . ').'];
        }
        if ((int) $f['size'] > 3145728) {
            return [$current, 'A imagem é demasiado grande (máx. 3 MB).'];
        }
        $info = @getimagesize($f['tmp_name']);
        $ext  = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
        if (!$info || !isset($ext[$info[2]])) {
            return [$current, 'Use uma imagem JPG, PNG ou WEBP.'];
        }
        $name = bin2hex(random_bytes(8)) . '.' . $ext[$info[2]];
        if (!@move_uploaded_file($f['tmp_name'], BL_ROOT . '/uploads/' . $name)) {
            return [$current, 'Não foi possível guardar a imagem (verifique as permissões da pasta uploads).'];
        }
        if ($current !== '') {
            @unlink(BL_ROOT . '/uploads/' . basename($current));
        }
        return [$name, ''];
    }

    public function save(Request $req, array $params)
    {
        $id  = (int) $req->input('id', '0');
        $cur = $id > 0 ? Event::find($id) : null;
        if ($id > 0 && !$cur) {
            $this->notFound('Evento não encontrado.');
        }
        $title  = one_line($req->input('title'), 160);
        $starts = utc_from_local($req->input('starts_at'));
        $ends   = $req->input('ends_at') !== '' ? utc_from_local($req->input('ends_at')) : null;
        $status = $req->input('status', 'draft');
        $errors = [];
        if (mb_strlen($title, 'UTF-8') < 3) {
            $errors[] = 'Indique o título do evento.';
        }
        if ($starts === null) {
            $errors[] = 'Indique a data e hora de início.';
        }
        if ($req->input('ends_at') !== '' && ($ends === null || ($starts !== null && $ends < $starts))) {
            $errors[] = 'A hora de fim é inválida (deve ser depois do início).';
        }
        if (!isset(Event::statuses()[$status])) {
            $status = 'draft';
        }
        list($image, $imgErr) = $this->handleImage($cur ? $cur['image'] : '');
        if ($imgErr !== '') {
            $errors[] = $imgErr;
        }
        if ($req->input('remove_image') === '1' && $cur && $cur['image'] !== '' && $image === $cur['image']) {
            @unlink(BL_ROOT . '/uploads/' . basename($cur['image']));
            $image = '';
        }
        if ($errors) {
            foreach ($errors as $m) {
                $this->flash('err', $m);
            }
            $this->redirect($id > 0 ? '/admin/eventos/' . $id . '/editar' : '/admin/eventos/novo');
        }
        $newId = Event::save([
            'title' => $title, 'summary' => one_line($req->input('summary'), 300), 'description' => clean($req->input('description'), 20000),
            'venue' => one_line($req->input('venue'), 160), 'city' => one_line($req->input('city'), 80),
            'starts_at' => $starts, 'ends_at' => $ends, 'image' => (string) $image, 'status' => $status,
        ], $id);
        Audit::log($id > 0 ? 'event_update' : 'event_create', 'event', $newId, $title);
        $this->flash('ok', 'Evento guardado.');
        $this->redirect('/admin/eventos/' . $newId . '/editar');
    }

    public function delete(Request $req, array $params)
    {
        $id = (int) $params['id'];
        $ev = Event::find($id);
        if ($ev && Event::delete($id)) {
            if ($ev['image'] !== '') {
                @unlink(BL_ROOT . '/uploads/' . basename($ev['image']));
            }
            Audit::log('event_delete', 'event', $id, $ev['title']);
            $this->flash('ok', 'Evento eliminado.');
            $this->redirect('/admin/eventos');
        }
        $this->flash('err', 'Não é possível eliminar um evento com pedidos. Despublique-o ou cancele-o.');
        $this->redirect('/admin/eventos/' . $id . '/editar');
    }

    private function parseMoney($s)
    {
        $s = str_replace([' ', ' ', 'MT'], '', (string) $s);
        $s = str_replace(',', '.', $s);
        return is_numeric($s) && (float) $s >= 0 && (float) $s <= 10000000 ? round((float) $s, 2) : null;
    }

    public function saveType(Request $req, array $params)
    {
        $eventId = (int) $params['id'];
        if (!Event::find($eventId)) {
            $this->notFound('Evento não encontrado.');
        }
        $tid  = (int) $req->input('type_id', '0');
        $back = '/admin/eventos/' . $eventId . '/editar';
        $cur  = $tid > 0 ? TicketType::find($tid) : null;
        if ($tid > 0 && (!$cur || (int) $cur['event_id'] !== $eventId)) {
            $this->notFound('Tipo de bilhete não encontrado.');
        }
        $name  = one_line($req->input('name'), 100);
        $price = $this->parseMoney($req->input('price'));
        $cap   = (int) $req->input('capacity', '0');
        $max   = (int) $req->input('max_per_order', '10');
        $ss    = $req->input('sale_start') !== '' ? utc_from_local($req->input('sale_start')) : null;
        $se    = $req->input('sale_end') !== '' ? utc_from_local($req->input('sale_end')) : null;
        $err   = '';
        if (mb_strlen($name, 'UTF-8') < 2) {
            $err = 'Indique o nome do bilhete (ex.: Geral, VIP).';
        } elseif ($price === null) {
            $err = 'Preço inválido (use números, ex.: 500 ou 500,50; 0 = gratuito).';
        } elseif ($cap < 1 || $cap > 100000) {
            $err = 'A lotação deve estar entre 1 e 100000.';
        } elseif ($max < 1 || $max > 50) {
            $err = 'O máximo por compra deve estar entre 1 e 50.';
        } elseif (($req->input('sale_start') !== '' && $ss === null) || ($req->input('sale_end') !== '' && $se === null) || ($ss && $se && $se < $ss)) {
            $err = 'As datas de início/fim das vendas são inválidas.';
        }
        if ($err === '' && $cur) {
            $rows = TicketType::forEvent($eventId, false);
            foreach ($rows as $r) {
                if ((int) $r['id'] === $tid && $cap < $r['sold'] + $r['held']) {
                    $err = 'A lotação não pode ser inferior aos bilhetes já vendidos/reservados (' . ($r['sold'] + $r['held']) . ').';
                }
            }
        }
        if ($err !== '') {
            $this->flash('err', $err);
            $this->redirect($back . '?tipo=' . ($tid > 0 ? $tid : 'novo'));
        }
        TicketType::save([
            'event_id' => $eventId, 'name' => $name, 'description' => one_line($req->input('description'), 255),
            'price' => number_format($price, 2, '.', ''), 'capacity' => $cap, 'max_per_order' => $max,
            'sale_start' => $ss, 'sale_end' => $se, 'active' => $req->input('active') === '1' ? 1 : 0, 'sort' => (int) $req->input('sort', '0'),
        ], $tid);
        Audit::log($tid > 0 ? 'type_update' : 'type_create', 'event', $eventId, $name . ' · ' . $price . ' MT · lotação ' . $cap);
        $this->flash('ok', 'Tipo de bilhete guardado.');
        $this->redirect($back);
    }

    public function deleteType(Request $req, array $params)
    {
        $eventId = (int) $params['id'];
        $t = TicketType::find((int) $params['tid']);
        if ($t && (int) $t['event_id'] === $eventId && TicketType::delete((int) $t['id'])) {
            Audit::log('type_delete', 'event', $eventId, $t['name']);
            $this->flash('ok', 'Tipo de bilhete eliminado.');
        } else {
            $this->flash('err', 'Este tipo de bilhete já tem pedidos: não pode ser eliminado. Desactive-o.');
        }
        $this->redirect('/admin/eventos/' . $eventId . '/editar');
    }
}
