{!! $heading !!}

ID: {!! $product->id !!}
Name: {!! $product->name !!}
Description: {!! $product->description ?? 'Not provided' !!}
Price: {!! $product->price !!}
Category: {!! $product->categoryName !!}
Date: {!! $product->occurredAt !!} {!! config('app.timezone') !!}
