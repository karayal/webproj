<?php
class Service {
    public $service_id;
    public $title;
    public $freelancer_id;
    public $freelancer_name;
    public $category;
    public $subcategory;
    public $description;
    public $price;
    public $delivery_time;
    public $revisions_included;
    public $image_1;
    public $added_timestamp;
    
    public function __construct($data) {
        $this->service_id = $data['service_id'];
        $this->title = $data['title'];
        $this->freelancer_id = $data['freelancer_id'];
        $this->freelancer_name = $data['freelancer_name'];
        $this->category = $data['category'];
        $this->subcategory = $data['subcategory'];
        $this->description = $data['description'];
        $this->price = $data['price'];
        $this->delivery_time = $data['delivery_time'];
        $this->revisions_included = $data['revisions_included'];
        $this->image_1 = $data['image_1'];
        $this->added_timestamp = time();
    }
    
    public function getFormattedPrice() {
        return '$' . number_format($this->price, 2);
    }
    
    public function getFormattedDelivery() {
        return $this->delivery_time . ' days';
    }
    
    public function calculateServiceFee() {
        return $this->price * 0.05;
    }
    
    public function getTotalWithFee() {
        return $this->price + $this->calculateServiceFee();
    }
}
?>