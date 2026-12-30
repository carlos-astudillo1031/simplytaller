<?php

namespace App\Controllers;

class Reportes extends BaseController{

    public function __construct()
    {
        helper('session');
        $dbName = session()->get('db_nombre');
        if ($dbName) {
            \App\Libraries\DBManager::init($dbName);
        }
    }
    
     public function Transferencias(){
         return view('main/reportes/transferencias');
     }

     public function Dashboard(){
         return view('main/reportes/dashboard');
     }

     public function GetTransferencias(){
       $modelo_pago_os = new \App\Models\Pago_Os_Model();
       if ($this->request->isAJAX()) {
            $fecha_inicio = $this->request->getPost('fecha_inicio');
            $fecha_fin = $this->request->getPost('fecha_fin');
            $response = $modelo_pago_os->obtenerTransferencias($fecha_inicio, $fecha_fin);           
       }else{
           $response = [
               'status' => 'error',
               'message' => 'Error al obtener las transferencias'   
           ];
       }     
       header('Content-Type: application/json');
       echo json_encode($response);      
     }

    public function Get_kpis()
    {
        $kpiModel = new \App\Models\Kpi_Model();

        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(400, 'Bad Request');
        }

        $fecha_inicio = $this->request->getPost('fecha_inicio');
        $fecha_fin    = $this->request->getPost('fecha_fin');

        $inicio = is_string($fecha_inicio) ? \DateTime::createFromFormat('!Y-m-d', $fecha_inicio) : false;
        $fin = is_string($fecha_fin) ? \DateTime::createFromFormat('!Y-m-d', $fecha_fin) : false;
        if (!$inicio || !$fin || $inicio->format('Y-m-d') !== $fecha_inicio ||
            $fin->format('Y-m-d') !== $fecha_fin || $inicio > $fin) {
            return $this->response->setStatusCode(400)->setJSON(['message' => 'Rango de fechas inválido']);
        }

        return $this->response->setJSON($kpiModel->getResumenDashboard($fecha_inicio, $fecha_fin));
    }


}     
