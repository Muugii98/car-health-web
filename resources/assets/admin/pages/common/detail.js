export const conditionText = {any: 'Аль ч', new: 'Шинэ', used: 'Хуучин'};

export const carText = (car) => (car ? [car.name, car.year, car.engine].filter(Boolean).join(' · ') : '—');

export const offerStatus = {
    sent: {text: 'Илгээсэн', color: 'blue'},
    accepted: {text: 'Сонгогдсон', color: 'green'},
    rejected: {text: 'Татгалзсан', color: 'red'},
    withdrawn: {text: 'Буцаасан', color: 'default'},
};

export const requestStatus = {
    open: {text: 'Санал авч буй', color: 'orange'},
    accepted: {text: 'Сонгогдсон', color: 'green'},
    closed: {text: 'Хаагдсан', color: 'default'},
    cancelled: {text: 'Цуцлагдсан', color: 'red'},
};
