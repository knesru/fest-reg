<?php

namespace App\Http\Validation;

class ValidationMessages
{
    public static function getMessages()
    {
        return [
            'required' => 'Пожалуйста, заполните это поле',
            'string' => 'Поле должно содержать текст',
            'max' => [
                'string' => 'Слишком длинный текст',
                'file' => 'Размер файла не должен превышать :max килобайт',
            ],
            'email' => 'Пожалуйста, укажите корректный email',
            'integer' => 'Поле должно содержать число',
            'min' => [
                'numeric' => 'Значение должно быть не меньше :min',
                'file' => 'Размер файла должен быть не менее :min килобайт',
                'string' => 'Количество символов должно быть не менее :min',
                'array' => 'Количество элементов должно быть не менее :min',
            ],
            'image' => 'Файл должен быть изображением (JPG, PNG или GIF)',
            'in' => 'Пожалуйста, выберите один из предложенных вариантов',
        ];
    }

    public static function getStep1Messages()
    {
        return [
            'znak_auto.required' => 'Пожалуйста, укажите номер автомобиля',
            'znak_auto.max' => 'Номер автомобиля слишком длинный',
            'town_auto.required' => 'Пожалуйста, укажите город',
            'town_auto.max' => 'Название города слишком длинное',
        ];
    }

    public static function getStep2Messages()
    {
        return [
            'name_mark_auto.required' => 'Пожалуйста, укажите марку автомобиля',
            'name_mark_auto.max' => 'Название марки слишком длинное',
            'name_model_auto.required' => 'Пожалуйста, укажите модель автомобиля',
            'name_model_auto.max' => 'Название модели слишком длинное',
            'condition_auto.required' => 'Пожалуйста, укажите, сохранённый у вас автомобиль или восстановленный',
            'condition_auto.in' => 'Пожалуйста, выберите один из предложенных вариантов',
            'year_auto.required' => 'Пожалуйста, укажите год выпуска',
            'year_auto.integer' => 'Год выпуска должен быть числом',
            'year_auto.min' => 'Год выпуска не может быть раньше 1885',
            'year_auto.max' => 'Год выпуска не может быть больше текущего года',
            'name_club.required' => 'Пожалуйста, укажите название клуба',
            'name_club.max' => 'Название клуба слишком длинное',
            'name_owner.required' => 'Пожалуйста, укажите ФИО владельца',
            'name_owner.max' => 'ФИО владельца слишком длинное',
            'phone_owner.required' => 'Пожалуйста, укажите телефон',
            'phone_owner.max' => 'Номер телефона слишком длинный',
            'email_owner.required' => 'Пожалуйста, укажите email',
            'email_owner.email' => 'Пожалуйста, укажите корректный email',
            'email_owner.max' => 'Email слишком длинный',
            'rallye.required' => 'Пожалуйста, укажите, будете ли вы участвовать в ралли',
            'rallye.in' => 'Пожалуйста, выберите один из предложенных вариантов',
            'znak_auto.required' => 'Пожалуйста, укажите номер автомобиля',
            'znak_auto.max' => 'Номер автомобиля слишком длинный',
            'town_auto.required' => 'Пожалуйста, укажите город',
            'town_auto.max' => 'Название города слишком длинное',
            'captcha.required' => 'Пожалуйста, решите пример',
            'captcha.integer' => 'Ответ должен быть числом',
            'photos.required' => 'Пожалуйста, загрузите хотя бы одну фотографию',
            'photos.array' => 'Ошибка при загрузке фотографий',
            'photos.min' => 'Пожалуйста, загрузите хотя бы одну фотографию',
            'photos.max' => 'Можно загрузить не более 10 фотографий',
            'photos.*.image' => 'Файл должен быть изображением (JPG, PNG или GIF)',
            'photos.*.max' => 'Размер файла не должен превышать 10MB'
        ];
    }

    public static function getRallyStep1Messages()
    {
        return [
            'znak_auto.required' => 'Пожалуйста, укажите номер автомобиля',
            'znak_auto.max' => 'Номер автомобиля слишком длинный',
            'name_pilot.required' => 'Пожалуйста, укажите фамилию',
            'name_pilot.max' => 'Фамилия слишком длинная',
        ];
    }

    public static function getRallyStep2Messages()
    {
        return [
            'znak_auto.required' => 'Пожалуйста, укажите номер автомобиля',
            'znak_auto.max' => 'Номер автомобиля слишком длинный',
            'color_auto.required' => 'Пожалуйста, укажите цвет автомобиля',
            'name_pilot.required' => 'Пожалуйста, укажите ФИО пилота',
            'birthdate_pilot.required' => 'Пожалуйста, укажите дату рождения пилота',
            'name_pilot.max' => 'Имя пилота слишком длинное',
            'phone_pilot.required' => 'Пожалуйста, укажите телефон пилота',
            'phone_pilot.regex' => 'Телефон пилота укажите с кодом страны, например: +7 903 123-45-67',
            'name_shturman.required' => 'Пожалуйста, укажите ФИО штурмана',
            'birthdate_shturman.required' => 'Пожалуйста, укажите дату рождения штурмана',
            'phone_shturman.regex' => 'Телефон штурмана укажите с кодом страны, например: +7 903 123-45-67',
            'phone_shturman.required' => 'Пожалуйста, укажите телефон штурмана',
            'town.required' => 'Пожалуйста, укажите город пилота',
            'town_shturman.required' => 'Пожалуйста, укажите город штурмана',
            'email_crew.required' => 'Пожалуйста, укажите email экипажа',
            'email_crew.email' => 'Пожалуйста, укажите корректный email экипажа',
            'email_crew.max' => 'Email слишком длинный экипажа',
            'opyt_rally.required' => 'Пожалуйста, укажите желаемый зачёт',
            'opyt_rally.in' => 'Пожалуйста, укажите желаемый зачёт',
            'pilot_sport_license_number.required_if' => 'Укажите номер спортивной лицензии пилота',
            'pilot_sport_license_region.required_if' => 'Укажите регион РФ (лицензия пилота)',
            'shturman_sport_license_number.required_if' => 'Укажите номер спортивной лицензии штурмана',
            'shturman_sport_license_region.required_if' => 'Укажите регион РФ (лицензия штурмана)',
        ];
    }

    public static function getContestApplicationMessages()
    {
        return [
            'participation_type.required' => 'Пожалуйста, выберите «Человек» или «Коллектив»',
            'participation_type.in' => 'Пожалуйста, выберите один из предложенных вариантов',
            'name.required' => 'Пожалуйста, заполните это поле',
            'name.max' => 'Слишком длинный текст',
            'name_director.required_if' => 'Для коллектива укажите ФИО руководителя',
            'name_director.max' => 'Слишком длинный текст',
            'phone.required' => 'Пожалуйста, укажите телефон',
            'phone.regex' => 'Телефон укажите с кодом страны, например: +7 903 123-45-67',
            'email.required' => 'Пожалуйста, укажите email',
            'email.email' => 'Пожалуйста, укажите корректный email',
            'email.max' => 'Email слишком длинный',
            'city.required' => 'Пожалуйста, укажите город',
            'city.max' => 'Название города слишком длинное',
            'song_name.required' => 'Пожалуйста, укажите название песни',
            'song_name.max' => 'Название песни слишком длинное',
            'costume_name.required' => 'Пожалуйста, укажите описание костюма',
            'costume_name.max' => 'Слишком длинный текст',
            'epoch.required' => 'Пожалуйста, укажите эпоху',
            'epoch.max' => 'Слишком длинный текст',
            'style.required' => 'Пожалуйста, укажите стиль',
            'style.max' => 'Слишком длинный текст',
            'description.required' => 'Пожалуйста, заполните поле «О себе»',
            'description.max' => 'Текст не должен превышать :max символов',
        ];
    }
}